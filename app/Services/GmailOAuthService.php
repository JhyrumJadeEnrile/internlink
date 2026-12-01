<?php

namespace App\Services;

use App\Models\GmailConnection;
use App\Models\User;
use Google\Client;
use Google\Service\Gmail;
use GuzzleHttp\Client as HttpClient;
use RuntimeException;

class GmailOAuthService
{
    public function client(): Client
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirect = config('services.google.redirect');

        if (! is_string($clientId) || trim($clientId) === ''
            || ! is_string($clientSecret) || trim($clientSecret) === ''
            || ! is_string($redirect) || trim($redirect) === '') {
            throw new RuntimeException(
                'Google OAuth is not configured. Set GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REDIRECT_URI.'
            );
        }

        $client = new Client;
        $client->setHttpClient(new HttpClient(['connect_timeout' => 5, 'timeout' => 15]));
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirect);
        $client->addScope(Gmail::GMAIL_READONLY);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return $client;
    }

    public function authUrl(string $state): string
    {
        $client = $this->client();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    public function connectWithCode(User $supervisor, string $code): GmailConnection
    {
        if ($supervisor->role !== 'supervisor') {
            throw new RuntimeException('Only supervisors can connect a Gmail account.');
        }

        $client = $this->client();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new RuntimeException('Google token exchange failed: '.$token['error']);
        }

        if (empty($token['refresh_token'])) {
            throw new RuntimeException(
                'Google did not return a refresh token. Revoke this app in Google Account permissions and reconnect.'
            );
        }

        $client->setAccessToken($token);
        $email = (new Gmail($client))->users->getProfile('me')->getEmailAddress();

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Google did not return a valid Gmail address.');
        }

        return GmailConnection::updateOrCreate(
            ['user_id' => $supervisor->id],
            ['email' => $email, 'refresh_token' => $token['refresh_token']]
        );
    }

    public function accessTokenFor(GmailConnection $connection): string
    {
        $client = $this->client();
        $token = $client->fetchAccessTokenWithRefreshToken($connection->refresh_token);

        if (isset($token['error'])) {
            throw new RuntimeException('Google access token refresh failed: '.$token['error']);
        }

        if (! isset($token['access_token']) || ! is_string($token['access_token']) || $token['access_token'] === '') {
            throw new RuntimeException('Google did not return an access token.');
        }

        if (! empty($token['refresh_token'])) {
            $connection->update(['refresh_token' => $token['refresh_token']]);
        }

        return $token['access_token'];
    }
}
