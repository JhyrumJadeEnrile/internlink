/* =========================================================
   SAMPLE DATA. Replace with Laravel REST API responses.
   Mirrors the tables in the manuscript: users, ojt_details,
   time_logs, daily/weekly journals, ojt_documents, messages.
   ========================================================= */
const state = {
  role:"coordinator", page:"dashboard", filter:"All", search:"",
  students:[
    { id:1, name:"Maria Santos",   program:"BTVTE-ICT-CP", company:"Acme Tech Solutions", supervisor:"Engr. R. Mendoza", rendered:240, required:300, checklist:7, status:"Ready" },
    { id:2, name:"Juan Dela Cruz", program:"BTVTE-ICT-CP", company:"Nexa Systems Inc.",   supervisor:"Ms. L. Garcia",    rendered:180, required:300, checklist:6, status:"Pending docs" },
    { id:3, name:"Ana Reyes",      program:"BTVTE-ICT-CP", company:"Orbit Digital PH",    supervisor:"Mr. P. Tan",       rendered:95,  required:300, checklist:5, status:"Pending docs" },
    { id:4, name:"Carlo Mendoza",  program:"BTVTE-ICT-CP", company:"Not assigned",        supervisor:"Not assigned",     rendered:0,   required:300, checklist:2, status:"Not started" },
    { id:5, name:"Bea Villanueva", program:"BTVTE-ICT-CP", company:"CloudPeak Corp.",     supervisor:"Engr. J. Lim",     rendered:300, required:300, checklist:8, status:"Ready" },
    { id:6, name:"Mark Bautista",  program:"BTVTE-ICT-CP", company:"Datapoint Solutions", supervisor:"Ms. R. Cruz",      rendered:150, required:300, checklist:8, status:"Ready" }
  ],
  requirements:[
    { label:"Memorandum of Agreement (MOA)", note:"Signed by company and TUP-Taguig", done:true },
    { label:"Liability waiver",              note:"Signed by student and parent or guardian", done:true },
    { label:"Resume",                        note:"Latest version, PDF format", done:true },
    { label:"SIT clearance",                 note:"Released by the SIT coordinator", done:true },
    { label:"Endorsement letter",            note:"From the College of Education and Science", done:true },
    { label:"Company acceptance",            note:"Host company confirmation", done:true },
    { label:"Orientation attendance",        note:"Pre-deployment briefing", done:false },
    { label:"Health and safety form",        note:"Required before the first time log", done:false }
  ],
  weekHours:[ {d:"Mon",h:6}, {d:"Tue",h:7.5}, {d:"Wed",h:8}, {d:"Thu",h:5}, {d:"Fri",h:8}, {d:"Sat",h:0}, {d:"Sun",h:0} ],
  logs:[
    { id:1, date:"Nov 17, 2026", in:"08:02", out:"17:05", hours:8.0, gps:"Verified (host site)", photo:true, status:"Pending" },
    { id:2, date:"Nov 16, 2026", in:"08:10", out:"16:30", hours:7.3, gps:"Verified (host site)", photo:true, status:"Approved" },
    { id:3, date:"Nov 13, 2026", in:"08:00", out:"12:55", hours:4.9, gps:"Outside host site",    photo:true, status:"Returned" },
    { id:4, date:"Nov 12, 2026", in:"08:05", out:"17:00", hours:8.0, gps:"Verified (host site)", photo:true, status:"Approved" }
  ],
  docs:[
    { id:1, student:"Maria Santos",   type:"MOA",           file:"MOA_Santos.pdf",      status:"Approved" },
    { id:2, student:"Juan Dela Cruz", type:"Waiver",        file:"Waiver_DelaCruz.pdf", status:"Pending" },
    { id:3, student:"Ana Reyes",      type:"Resume",        file:"Resume_Reyes.pdf",    status:"Pending" },
    { id:4, student:"Bea Villanueva", type:"SIT clearance", file:"Clearance_BV.pdf",    status:"Submitted" },
    { id:5, student:"Mark Bautista",  type:"Endorsement",   file:"Endorse_MB.pdf",      status:"Returned" }
  ],
  journal:{ week:"Nov 16 to Nov 20, 2026", status:"Draft",
    content:"Monday: Attended the onboarding briefing and set up the development environment.\nTuesday: Assisted in cleaning the product database and fixing duplicate records.\n" },
  chat:[
    { who:"SIT Coordinator", text:"Good morning. Please upload the signed waiver before Friday.", me:false, time:"8:12 AM" },
    { who:"Me", text:"Noted, Ma'am. I will upload it today.", me:true, time:"8:20 AM" },
    { who:"Engr. R. Mendoza (Supervisor)", text:"Please check the time log for Nov 13. It was logged outside the host site.", me:false, time:"9:45 AM" }
  ],
  timer:{ running:false, start:0, base:0, elapsed:0, id:null },
  gps:"Not captured yet"
};

/* Top navigation tabs per role (replaces the sidebar) */
const NAV = {
  student:[["dashboard","Dashboard"],["logs","Time Logs"],["journal","Journal"],["docs","Documents"],["profile","Profile"],["messages","Messages"]],
  coordinator:[["dashboard","Dashboard"],["students","People"],["hours","Required Hours"],["docreview","Document Review"],["report","OJT Report"],["profile","Profile"],["messages","Messages"]],
  supervisor:[["dashboard","Dashboard"],["approvals","Approvals"],["company","Company"],["profile","Profile"],["messages","Messages"]]
};
const ROLES = {
  student:{ label:"Student", user:"Maria Santos", initials:"MS" },
  supervisor:{ label:"Supervisor", user:"Engr. R. Mendoza", initials:"RM" },
  coordinator:{ label:"Coordinator", user:"Ivan Ray Ancero", initials:"IA" }
};

/* ---------- One icon set for every view (stroke icons, 24px grid) ---------- */
const ICONS = {
  home:      '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/>',
  clock:     '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  hourglass: '<path d="M6 2h12M6 22h12M7 2c0 5 5 6 5 10s-5 5-5 10M17 2c0 5-5 6-5 10s5 5 5 10"/>',
  check:     '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
  circle:    '<circle cx="12" cy="12" r="8"/>',
  record:    '<circle cx="12" cy="12" r="5" fill="currentColor"/>',
  play:      '<path d="M8 5v14l11-7z" fill="currentColor"/>',
  pause:     '<rect x="7" y="5" width="3.5" height="14" rx="1" fill="currentColor"/><rect x="13.5" y="5" width="3.5" height="14" rx="1" fill="currentColor"/>',
  stop:      '<rect x="6" y="6" width="12" height="12" rx="2" fill="currentColor"/>',
  pen:       '<path d="M4 20h4L19 9l-4-4L4 16v4z"/>',
  upload:    '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
  download:  '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
  mail:      '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
  file:      '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/>',
  users:     '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5M16 4.5a3.5 3.5 0 010 7M18 14.5c1.7.8 2.8 2.7 3 5.5"/>',
  arrow:     '<path d="M7 17L17 7M9 7h8v8"/>',
  chevron:   '<path d="M6 9l6 6 6-6"/>',
  bell:      '<path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/>',
  close:     '<path d="M6 6l12 12M18 6L6 18"/>',
  calendar:  '<rect x="3" y="4" width="18" height="17" rx="3"/><path d="M3 10h18M8 2v4M16 2v4"/>'
};
function icon(name, size){
  const s = size || 18;
  return `<svg class="ico-svg" width="${s}" height="${s}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]||""}</svg>`;
}

/* ---------------- Helpers ---------------- */
const $ = s => document.querySelector(s);
const initials = n => n.split(" ").map(p=>p[0]).slice(0,2).join("");
const pct = (a,b) => b ? Math.round((a/b)*100) : 0;
const esc = t => String(t).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
function badge(s){
  const m={"Ready":"ok","Approved":"ok","Done":"ok","Verified (host site)":"ok","Pending":"warn","Pending docs":"warn",
    "Submitted":"info","Draft":"info","Returned":"bad","Not started":"bad","Outside host site":"bad"};
  return `<span class="badge ${m[s]||"info"}">${esc(s)}</span>`;
}

/* ---------------- Navigation and rendering ---------------- */
function renderNav(){
  $("#nav").innerHTML = NAV[state.role].map(([id,label])=>
    `<button class="${state.page===id?"active":""}" onclick="go('${id}')">${label}</button>`).join("");
}
function go(p){ state.page=p; render(); window.scrollTo(0,0); }
function switchRole(r){
  state.role=r; state.page=NAV[r][0][0];
  $("#roleBadge").textContent=ROLES[r].label;
  $("#avatarBtn").textContent=ROLES[r].initials;
  if($("#roleSelect")) $("#roleSelect").value=r;
  render();
}
function render(){
  renderNav();
  if(state.page==="profile"){ $("#content").innerHTML = profilePage(); renderModal(); return; }
  const P = {
    student:{ dashboard:stDashboard, logs:stLogs, journal:stJournal, docs:stDocs, messages:messagesPage },
    coordinator:{ dashboard:crDashboard, students:crPeople, hours:crHours, docreview:crDocReview, report:crReport, messages:messagesPage },
    supervisor:{ dashboard:svDashboard, approvals:svApprovals, company:svCompany, messages:messagesPage }
  };
  const fn = P[state.role][state.page] || P[state.role][NAV[state.role][0][0]];
  $("#content").innerHTML = fn();
  renderModal();
  if(state.role==="student" && state.timer.running) tick();
}
function toggleAcc(el){ el.parentElement.classList.toggle("open"); }
function acc(title, body, open){
  return `<div class="acc ${open?"open":""}">
    <button class="acc-head" onclick="toggleAcc(this)">${title}<span class="chev">${icon("chevron")}</span></button>
    <div class="acc-body">${body}</div>
  </div>`;
}

/* =========================================================
   STUDENT PAGES (layout follows the reference screenshot)
   ========================================================= */
const WEEK_GOAL = 40;
function trackerCard(){
  return `<div class="card">
      <div class="card-head">
        <h2>Time tracker</h2>
        <button class="round" title="Open time logs" onclick="go('logs')">${icon("arrow")}</button>
      </div>
      <div class="tracker">
        <div class="ring">
          <svg width="220" height="220" viewBox="0 0 220 220">
            <circle cx="110" cy="110" r="92" fill="none" stroke="#E0F2FE" stroke-width="14"/>
            <circle id="ringArc" cx="110" cy="110" r="92" fill="none" stroke="#0EA5E9" stroke-width="14"
              stroke-linecap="round" stroke-dasharray="578" stroke-dashoffset="578"/>
          </svg>
          <div class="center">
            <div class="clock" id="clock">00:00:00</div>
            <div class="muted" style="font-size:13px" id="clockLabel">Work time</div>
          </div>
        </div>
        <div class="controls">
          <button class="ctl" title="Clock in" onclick="toggleTimer()" id="playBtn">${icon("play")}</button>
          <button class="ctl" title="Pause" onclick="toggleTimer()">${icon("pause")}</button>
          <button class="ctl dark" title="Save time log" onclick="saveTimeLog()">${icon("stop")}</button>
        </div>
        <div class="gps-note" id="gpsNote">GPS: ${esc(state.gps)}<br>Photo required at time in and time out</div>
      </div>
    </div>`;
}

function logCard(){
  const recent = state.logs.slice(0,3);
  return `<div class="card">
    <div class="card-head">
      <div>
        <h2>Time logs</h2>
        <div class="muted" style="font-size:12px;margin-top:3px">Latest entries</div>
      </div>
      <button class="round" title="Open time logs" onclick="go('logs')">${icon("arrow")}</button>
    </div>
    <div class="log-list">
      ${recent.map(l=>`
        <div class="log-row">
          <div class="log-ico">${icon("clock",18)}</div>
          <div class="log-main">
            <div class="log-date">${l.date}</div>
            <div class="log-meta">${l.in} to ${l.out}<span class="dot-sep">•</span>${l.hours.toFixed(1)} h</div>
          </div>
          <span class="log-status s-${l.status.toLowerCase()}">${l.status}</span>
        </div>`).join("")}
    </div>
    <div class="log-foot">
      <span class="muted" style="font-size:12px">${state.logs.length} entries this training period</span>
      <button class="btn btn-primary btn-sm" onclick="go('logs')">Open time logs</button>
    </div>
  </div>`;
}

function stDashboard(){
  const me = state.students[0];
  const done = state.requirements.filter(r=>r.done).length, total = state.requirements.length;
  const week = state.weekHours.reduce((s,x)=>s+x.h,0);
  const maxH = Math.max(...state.weekHours.map(x=>x.h),1);
  const hi = state.weekHours.reduce((b,x,i)=> x.h>state.weekHours[b].h?i:b,0);
  const left = me.required - me.rendered;

  return `
  ${heroBlock("Welcome in,",
    [
      {label:"Checklist", pct:pct(done,total), tone:"dark", sub:`${done} of ${total} items completed`},
      {label:"Training hours", pct:pct(me.rendered,me.required), tone:"", sub:`${me.rendered} of ${me.required} hours verified`},
      {label:"Journal", pct:pct(2,3), tone:"soft", sub:"2 weeks submitted, 1 draft"}
    ],
    [
      {icon:"clock", label:"Hours rendered", value:me.rendered},
      {icon:"hourglass", label:"Hours left", value:left},
      {icon:"check", label:"Checklist", value:`${done}/${total}`}
    ])}

  <section class="grid c-main">
    <!-- Profile -->
    ${profileCard(me, `${week.toFixed(1)} h`, true)}

    <!-- Progress chart -->
    <div class="card">
      <div class="card-head">
        <h2>Progress</h2>
        <button class="round" title="Open time logs" onclick="go('logs')">${icon("arrow")}</button>
      </div>
      ${weekRings(state.weekHours, 8, week, WEEK_GOAL)}
    </div>

    ${logCard()}

    <!-- Dark checklist panel (like Onboarding Task) -->
    <div class="card dark-panel" style="grid-row:span 2">
      <div class="card-head">
        <h2 style="color:#fff">Deployment checklist</h2>
        <div style="font-size:30px;font-weight:600">${done}/${total}</div>
      </div>
      <div class="muted" style="font-size:12px;margin:-6px 0 14px">Your coordinator is notified automatically when all items are complete.</div>
      <div class="list">
        ${state.requirements.map(r=>`
          <div class="item ${r.done?"done":""}">
            <div class="ck">${r.done?icon("check"):icon("circle")}</div>
            <div class="txt">${esc(r.label)}<small>${esc(r.note)}</small></div>
          </div>`).join("")}
      </div>
    </div>

    <!-- Accordion rows (like Pension / Devices / Compensation) -->
    <div class="card span-2">
      ${acc("Requirements and documents", "Upload your MOA, waiver, resume, and clearance from the Documents tab. Status is shown for each file.", true)}
      ${acc("Host company", `${esc(me.company)}<br>Supervisor: ${esc(me.supervisor)}`)}
      ${acc("Hours summary", `${me.rendered} of ${me.required} required hours verified. ${left} hours remaining.`)}
      ${acc("Evaluation", "Your supervisor evaluates your competencies at the end of the training period.")}
    </div>

    <!-- Weekly calendar -->
    <div class="card span-2">
      <div class="cal-top">
        <h2>Weekly schedule</h2>
        <div style="display:flex;gap:8px"><span class="pill-sm">Week view</span><span class="pill-sm on">Nov 16 to 20, 2026</span></div>
      </div>
      <div class="cal">
        <div></div>
        ${[["16","Mon"],["17","Tue"],["18","Wed"],["19","Thu"],["20","Fri"]].map(([d,n])=>`<div class="h"><b>${d}</b>${n}</div>`).join("")}
        ${["8:00","9:00","10:00","11:00"].map((hr,i)=>`
          <div class="hour">${hr}</div>
          ${[0,1,2,3,4].map(col=>`<div class="slot">
            ${(i===0&&col===0)?`<div class="event">Clock in<br>08:00</div>`:""}
            ${(i===1&&col===1)?`<div class="event navy">Supervisor review<br>09:00</div>`:""}
            ${(i===1&&col===3)?`<div class="event light">Orientation<br>09:00</div>`:""}
            ${(i===2&&col===4)?`<div class="event light">Weekly journal due<br>10:00</div>`:""}
          </div>`).join("")}`).join("")}
      </div>
    </div>
  </section>`;
}

function stLogs(){
  const total = state.logs.reduce((s,l)=>s+l.hours,0);
  const approved = state.logs.filter(l=>l.status==="Approved").reduce((s,l)=>s+l.hours,0);
  const pending = state.logs.filter(l=>l.status==="Pending").length;
  return `
  <section class="hero"><div><h1>Daily Time Logs</h1><p class="muted" style="margin-top:6px">Clock in and out here. Each entry is GPS and photo stamped, then approved by your supervisor.</p></div></section>
  <section class="grid c-2" style="margin-bottom:20px;align-items:start">
    ${trackerCard()}
    <div class="grid" style="gap:16px">
      <div class="card tile"><div class="ico">${icon("clock")}</div><div><div class="n">${total.toFixed(1)}</div><div class="l">Total logged hours</div></div></div>
      <div class="card tile"><div class="ico">${icon("check")}</div><div><div class="n">${approved.toFixed(1)}</div><div class="l">Approved hours</div></div></div>
      <div class="card tile"><div class="ico">${icon("clock")}</div><div><div class="n">${pending}</div><div class="l">Awaiting approval</div></div></div>
    </div>
  </section>
  <section class="card">
    <table>
      <thead><tr><th>Date</th><th>Time in</th><th>Time out</th><th>Hours</th><th>Location</th><th>Photo</th><th>Status</th></tr></thead>
      <tbody>${state.logs.map(l=>`
        <tr><td>${l.date}</td><td>${l.in}</td><td>${l.out}</td><td><b>${l.hours.toFixed(1)}</b></td>
        <td>${badge(l.gps)}</td><td>${l.photo?icon("check")+" Attached":"—"}</td><td>${badge(l.status)}</td></tr>`).join("")}
      </tbody>
    </table>
  </section>`;
}

function stJournal(){
  return `
  <section class="hero"><div><h1>Weekly Journal</h1><p class="muted" style="margin-top:6px">Week of ${esc(state.journal.week)}. Reflect on your tasks and what you learned.</p></div>
    <span class="badge info">${esc(state.journal.status)}</span></section>
  <section class="grid" style="grid-template-columns:1fr 2fr">
    <div class="card">
      <div class="card-head"><h2>Entries</h2></div>
      <div class="list">
        <div class="item"><div class="ck">${icon("pen")}</div><div class="txt">Week of Nov 16<small>Draft</small></div></div>
        <div class="item done"><div class="ck">${icon("check")}</div><div class="txt">Week of Nov 9<small>Submitted and approved</small></div></div>
        <div class="item done"><div class="ck">${icon("check")}</div><div class="txt">Week of Nov 2<small>Submitted and approved</small></div></div>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Journal editor</h2></div>
      <div class="field">
        <label>Summary of tasks and reflections</label>
        <textarea oninput="state.journal.content=this.value" placeholder="Describe what you did and what you learned...">${esc(state.journal.content)}</textarea>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">
        <button class="btn btn-ghost" onclick="saveJournal('Draft')">Save draft</button>
        <button class="btn btn-primary" onclick="saveJournal('Submitted')">Submit</button>
      </div>
      <div id="journalMsg" style="margin-top:12px"></div>
    </div>
  </section>`;
}
function saveJournal(s){
  state.journal.status = s==="Draft" ? "Draft" : "Submitted";
  const msg = s==="Draft" ? "Draft saved." : "Journal submitted to your supervisor and coordinator.";
  render();
  const el=$("#journalMsg"); if(el) el.innerHTML=`<div class="notice ok">${msg}</div>`;
}

function stDocs(){
  const mine = state.docs.filter(d=>d.student===ROLES.student.user);
  return `
  <section class="hero"><div><h1>Documents</h1><p class="muted" style="margin-top:6px">Upload SIT requirements. The coordinator reviews each file.</p></div></section>
  <section class="grid c-2">
    <div class="card">
      <div class="card-head"><h2>Upload requirement</h2></div>
      <div class="dropzone">
        <div style="font-size:30px;color:var(--sky-600)">${icon("upload")}</div>
        <p><b>Drag and drop your file here</b></p>
        <p class="muted" style="font-size:12px;margin-top:4px">PDF, DOCX, JPG up to 10 MB</p>
        <button class="btn btn-primary" style="margin-top:14px" onclick="alert('File picker opens here. The file is sent to the Laravel API and stored with its metadata in ojt_documents.')">Choose file</button>
      </div>
      <div class="field" style="margin-top:16px">
        <label>Document type</label>
        <select><option>MOA</option><option>Liability waiver</option><option>Resume</option><option>SIT clearance</option><option>Endorsement letter</option></select>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Document registry</h2></div>
      <table>
        <thead><tr><th>File</th><th>Type</th><th>Status</th></tr></thead>
        <tbody>${mine.concat([{id:9,type:"Liability waiver",file:"Waiver_Santos.pdf",status:"Pending"}])
          .map(d=>`<tr><td>${esc(d.file)}</td><td>${esc(d.type)}</td><td>${badge(d.status)}</td></tr>`).join("")}
        </tbody>
      </table>
    </div>
  </section>`;
}

/* =========================================================
   COORDINATOR PAGES
   ========================================================= */

/* ---------- Featured student profile card (photo, with initials fallback) ---------- */
function profileCard(s, pillText, canChange){
  const photos = state.photos || {};
  const src = photos[s.id] || `assets/students/${s.id}.jpg`;
  return `<div class="card profile">
    <img src="${src}" alt="Photo of ${esc(s.name)}" onerror="this.remove()">
    <div class="initials">${initials(s.name)}</div>
    ${canChange ? `<label class="photo-btn">Change photo
      <input type="file" accept="image/*" hidden onchange="setPhoto(${s.id},event)">
    </label>` : ""}
    <div class="foot">
      <div><small class="tag-line">SIT student</small><b>${esc(s.name)}</b><br><small>${esc(s.program)}<br>${esc(s.company)}</small></div>
      <span class="glasspill">${pillText}</span>
    </div>
  </div>`;
}
function setPhoto(id, e){
  const f = e.target.files[0]; if(!f) return;
  const r = new FileReader();
  r.onload = () => { state.photos = {...(state.photos||{}), [id]: r.result}; render(); };
  r.readAsDataURL(f);
}

/* ---------- Shared dashboard building blocks (same look as the student dashboard) ---------- */
function ringCard(title, pctVal, center, sub, openPage){
  const off = 578*(1-Math.min(pctVal,100)/100);
  return `<div class="card">
    <div class="card-head"><h2>${title}</h2><button class="round" title="Open" onclick="go('${openPage}')">${icon("arrow")}</button></div>
    <div class="tracker">
      <div class="ring">
        <svg width="220" height="220" viewBox="0 0 220 220">
          <circle cx="110" cy="110" r="92" fill="none" stroke="#E0F2FE" stroke-width="14"/>
          <circle cx="110" cy="110" r="92" fill="none" stroke="#0EA5E9" stroke-width="14" stroke-linecap="round" stroke-dasharray="578" stroke-dashoffset="${off}"/>
        </svg>
        <div class="center"><div class="clock" style="font-size:44px">${center}</div><div class="muted" style="font-size:13px">${sub}</div></div>
      </div>
    </div>
  </div>`;
}
/* Circular progress for the student Progress card */
function ringSVG(size, stroke, r, fraction, color, track){
  const C = 2*Math.PI*r;
  const off = C*(1-Math.min(Math.max(fraction,0),1));
  const c = size/2;
  return `<svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}" style="transform:rotate(-90deg)">
    <circle cx="${c}" cy="${c}" r="${r}" fill="none" stroke="${track}" stroke-width="${stroke}"/>
    <circle cx="${c}" cy="${c}" r="${r}" fill="none" stroke="${color}" stroke-width="${stroke}" stroke-linecap="round"
      stroke-dasharray="${C}" stroke-dashoffset="${off}"/>
  </svg>`;
}
function weekRings(items, goal, weekTotal, weekGoal){
  const weekFrac = weekTotal/weekGoal;
  const best = items.reduce((b,x,i)=> x.v>items[b].v?i:b, 0);
  return `
    <div class="wk-hero">
      <div class="wk-ring">
        ${ringSVG(150, 14, 64, weekFrac, "#0EA5E9", "rgba(255,255,255,.85)")}
        <div class="wk-center">
          <div class="wk-num">${weekTotal.toFixed(1)}<span>h</span></div>
          <div class="wk-sub">of ${weekGoal} h</div>
        </div>
      </div>
      <div class="wk-facts">
        <div><span class="wk-k">${pct(weekTotal,weekGoal)}%</span><span class="wk-v">weekly goal reached</span></div>
        <div><span class="wk-k">${items.filter(x=>x.v>=goal).length}</span><span class="wk-v">days at the ${goal} h goal</span></div>
      </div>
    </div>
</div>`;
}

function goalBarChart(items, goal, goalLabel){
  const maxV = Math.max(...items.map(x=>x.v), goal||0, 1) * 1.15;
  const hi = items.reduce((b,x,i)=> x.v>items[b].v?i:b, 0);
  const goalPos = goal ? (goal/maxV)*100 : 0;
  return `<div class="bc">
    <div class="bc-area">
      ${goal ? `<div class="bc-goal" style="bottom:${goalPos}%"><span>${goalLabel||("Goal "+goal)}</span></div>` : ""}
      ${items.map((x,i)=>{
        const h = x.v>0 ? Math.max((x.v/maxV)*100, 4) : 0;
        return `<div class="bc-col ${i===hi && x.v>0 ? "hi" : ""}">
          <span class="bc-val">${x.v}${x.unit ? " " + x.unit : ""}</span>
          <div class="bc-bar" style="height:${h}%"></div>
        </div>`;}).join("")}
    </div>
    <div class="bc-days">${items.map(x=>`<span>${x.d}</span>`).join("")}</div>
  </div>`;
}

/* Original chart used by the coordinator and supervisor views */
function barChart(items){
  const maxV = Math.max(...items.map(x=>x.v),1);
  const hi = items.reduce((b,x,i)=> x.v>items[b].v?i:b,0);
  return `<div class="chart">${items.map((x,i)=>{
    const h = Math.max(x.v/maxV*100,4);
    return `<div class="col ${i===hi?"hi":""}"><div class="track">
      ${i===hi?`<span class="tag" style="bottom:${h}%">${x.v} ${x.unit}</span>`:""}
      <div class="stick" style="height:${h}%"></div></div>
      <div class="day">${x.d}</div></div>`;}).join("")}</div>`;
}
function weekCal(title, events){
  const days=[["16","Mon"],["17","Tue"],["18","Wed"],["19","Thu"],["20","Fri"]];
  const hours=["8:00","9:00","10:00","11:00"];
  return `<div class="card span-2">
    <div class="cal-top"><h2>${title}</h2>
      <div style="display:flex;gap:8px"><span class="pill-sm">Week view</span><span class="pill-sm on">Nov 16 to 20, 2026</span></div></div>
    <div class="cal">
      <div></div>
      ${days.map(([d,n])=>`<div class="h"><b>${d}</b>${n}</div>`).join("")}
      ${hours.map((hr,r)=>`<div class="hour">${hr}</div>
        ${[0,1,2,3,4].map(c=>{
          const ev = events.find(e=>e.r===r && e.c===c);
          return `<div class="slot">${ev?`<div class="event ${ev.cls||""}">${ev.text}</div>`:""}</div>`;
        }).join("")}`).join("")}
    </div></div>`;
}
function heroBlock(title, metrics, nums){
  return `<section class="hero">
    <h1>${title}</h1>
    <div class="hero-row">
      <div class="metrics">${metrics.map(m=>`
        <div class="metric">
          <div class="m-top"><span class="m-label">${m.label}</span><span class="m-pct">${m.pct}%</span></div>
          <div class="m-track"><div class="m-fill ${m.tone||""}" style="width:${m.pct}%"></div></div>
          <div class="m-sub">${m.sub||""}</div>
        </div>`).join("")}
      </div>
      <div class="bignums">${nums.map(n=>`<div class="bignum"><div class="ico">${icon(n.icon)} ${n.label}</div><div class="n">${n.value}</div></div>`).join("")}</div>
    </div>
  </section>`;
}

/* =========================================================
   COORDINATOR DASHBOARD (same layout as the student dashboard)
   ========================================================= */
function crDashboard(){
  const S=state.students, n=S.length;
  const ready=S.filter(s=>s.status==="Ready").length;
  const pending=S.filter(s=>s.status==="Pending docs").length;
  const notStarted=S.filter(s=>s.status==="Not started").length;
  const hrs=S.reduce((s,x)=>s+x.rendered,0), req=S.reduce((s,x)=>s+x.required,0);
  const checklistPct = pct(S.reduce((s,x)=>s+x.checklist,0), n*8);
  const docsReviewed = state.docs.filter(d=>d.status==="Approved").length;
  const week = [{d:"M",v:3,unit:"docs"},{d:"T",v:5,unit:"docs"},{d:"W",v:2,unit:"docs"},{d:"T",v:6,unit:"docs"},{d:"F",v:4,unit:"docs"},{d:"S",v:0,unit:"docs"},{d:"S",v:0,unit:"docs"}];
  const weekTotal = week.reduce((s,x)=>s+x.v,0);
  const att = S.filter(s=>s.status!=="Ready");

  return `
  ${heroBlock("Welcome in,",
    [
      {label:"Ready to deploy", pct:pct(ready,n), tone:"dark", sub:`${ready} of ${n} students`},
      {label:"Checklist completion", pct:checklistPct, tone:"", sub:"Items completed across all students"},
      {label:"Documents approved", pct:pct(docsReviewed,state.docs.length), tone:"soft", sub:`${docsReviewed} of ${state.docs.length} documents`}
    ],
    [
      {icon:"users", label:"Students", value:n},
      {icon:"check", label:"Ready", value:ready},
      {icon:"clock", label:"Hours verified", value:hrs}
    ])}

  <section class="grid c-main">
    <!-- Profile card -->
    ${profileCard(state.students[0], `${state.students[0].rendered}/${state.students[0].required} h`, false)}

    <!-- Weekly document activity -->
    <div class="card">
      <div class="card-head"><h2>Document activity</h2><button class="round" title="Open document review" onclick="go('docreview')">${icon("arrow")}</button></div>
      <div style="display:flex;gap:18px;align-items:flex-end;margin-bottom:4px">
        <div class="big-num">${weekTotal}</div>
        <div class="muted" style="font-size:12px;line-height:1.4;padding-bottom:6px">Documents received<br>this week</div>
      </div>
      ${barChart(week)}
    </div>

    ${ringCard("Deployment readiness", pct(ready,n), `${pct(ready,n)}%`, `${ready} of ${n} ready`, "students")}

    <!-- Needs attention (dark panel) -->
    <div class="card dark-panel" style="grid-row:span 2">
      <div class="card-head">
        <h2 style="color:#fff">Needs attention</h2>
        <div style="font-size:30px;font-weight:600">${att.length}/${n}</div>
      </div>
      <div class="muted" style="font-size:12px;margin:-6px 0 14px">Students not yet cleared for deployment.</div>
      <div class="list">
        ${att.map(s=>`
          <div class="item">
            <div class="ck">${s.checklist}</div>
            <div class="txt">${esc(s.name)}<small>${esc(s.company)}</small></div>
            ${badge(s.status)}
          </div>`).join("")}
      </div>
    </div>

    <!-- Accordion rows -->
    <div class="card span-2">
      ${acc("Automatic alerts", "Students who complete all 8 checklist items are flagged as Ready and you are notified.", true)}
      ${acc("Document reviews", `${state.docs.filter(d=>d.status==="Pending"||d.status==="Submitted").length} documents waiting for review.`)}
      ${acc("Hours verification", `${pct(hrs,req)}% of total required hours are verified across assigned students.`)}
      ${acc("Student list", `<table style="margin-top:4px">${S.slice(0,4).map(s=>`<tr><td style="padding:6px 0">${esc(s.name)}</td><td style="padding:6px 0">${s.checklist}/8</td><td style="padding:6px 0;text-align:right">${badge(s.status)}</td></tr>`).join("")}</table>`)}
    </div>

    ${weekCal("Deadlines this week", [
      {r:0,c:0,text:"Document review<br>8:00"},
      {r:1,c:1,text:"Batch 2 briefing<br>9:00",cls:"navy"},
      {r:1,c:3,text:"Supervisor call<br>9:00",cls:"light"},
      {r:2,c:4,text:"Report due<br>10:00",cls:"light"}
    ])}
  </section>`;
}

/* =========================================================
   SUPERVISOR DASHBOARD (same layout as the student dashboard)
   ========================================================= */
function svDashboard(){
  const co = state.students[0].company;
  const mine = state.students.filter(s=>s.company===co);
  const pendingLogs = state.logs.filter(l=>l.status==="Pending").length;
  const approvedLogs = state.logs.filter(l=>l.status==="Approved").length;
  const hrs = mine.reduce((s,x)=>s+x.rendered,0), req = mine.reduce((s,x)=>s+x.required,0);
  const onTrack = mine.filter(s=>pct(s.rendered,s.required)>=50).length;
  const week = [{d:"M",v:1,unit:"logs"},{d:"T",v:2,unit:"logs"},{d:"W",v:1,unit:"logs"},{d:"T",v:0,unit:"logs"},{d:"F",v:2,unit:"logs"},{d:"S",v:0,unit:"logs"},{d:"S",v:0,unit:"logs"}];
  const weekTotal = week.reduce((s,x)=>s+x.v,0);

  return `
  ${heroBlock("Welcome in,",
    [
      {label:"Logs approved", pct:pct(approvedLogs,state.logs.length), tone:"dark", sub:`${approvedLogs} of ${state.logs.length} logs`},
      {label:"Hours verified", pct:pct(hrs,req), tone:"", sub:`${hrs} of ${req} hours`},
      {label:"Trainees on track", pct:pct(onTrack,mine.length), tone:"soft", sub:`${onTrack} of ${mine.length} trainees`}
    ],
    [
      {icon:"users", label:"Trainees", value:mine.length},
      {icon:"clock", label:"To approve", value:pendingLogs},
      {icon:"clock", label:"Hours", value:hrs}
    ])}

  <section class="grid c-main">
    <!-- Profile card -->
    ${profileCard(state.students[0], `${state.students[0].rendered}/${state.students[0].required} h`, false)}

    <!-- Weekly log activity -->
    <div class="card">
      <div class="card-head"><h2>Log activity</h2><button class="round" title="Open approvals" onclick="go('approvals')">${icon("arrow")}</button></div>
      <div style="display:flex;gap:18px;align-items:flex-end;margin-bottom:4px">
        <div class="big-num">${weekTotal}</div>
        <div class="muted" style="font-size:12px;line-height:1.4;padding-bottom:6px">Logs submitted<br>this week</div>
      </div>
      ${barChart(week)}
    </div>

    ${ringCard("Hours verified", pct(hrs,req), `${pct(hrs,req)}%`, `${hrs} of ${req} hours`, "approvals")}

    <!-- Logs to approve (dark panel) -->
    <div class="card dark-panel" style="grid-row:span 2">
      <div class="card-head">
        <h2 style="color:#fff">Logs to approve</h2>
        <div style="font-size:30px;font-weight:600">${pendingLogs}</div>
      </div>
      <div class="muted" style="font-size:12px;margin:-6px 0 14px">GPS and photo stamped entries waiting for your decision.</div>
      <div class="list">
        ${state.logs.filter(l=>l.status==="Pending").map(l=>`
          <div class="item"><div class="ck">${icon("clock")}</div><div class="txt">${l.date}<small>${l.hours.toFixed(1)} h, ${esc(l.gps)}</small></div></div>`).join("") || `<div class="muted">Nothing to approve.</div>`}
      </div>
    </div>

    <!-- Accordion rows -->
    <div class="card span-2">
      ${acc("Trainees", `<table style="margin-top:4px">${mine.map(s=>`<tr><td style="padding:6px 0">${esc(s.name)}</td><td style="padding:6px 0">${s.rendered}/${s.required} h</td><td style="padding:6px 0;text-align:right">${badge(s.status)}</td></tr>`).join("")}</table>`, true)}
      ${acc("Journals", "Maria Santos, week of Nov 16. Awaiting your remarks.")}
      ${acc("Company profile", `${esc(co)}. Review and update the information on file.`)}
      ${acc("Returned logs", "Entries logged outside the host site must be returned to the student with a remark.")}
    </div>

    ${weekCal("Supervision schedule", [
      {r:0,c:0,text:"Log review<br>8:00"},
      {r:1,c:1,text:"Trainee check-in<br>9:00",cls:"navy"},
      {r:1,c:3,text:"Evaluation<br>9:00",cls:"light"},
      {r:2,c:4,text:"Journal remarks<br>10:00",cls:"light"}
    ])}
  </section>`;
}

function crPeople(){
  const f=state.filter, q=state.search.toLowerCase();
  const list=state.students.filter(s=>(f==="All"||s.status===f)&&(!q||s.name.toLowerCase().includes(q)||s.company.toLowerCase().includes(q)));
  return `
  <section class="hero"><div><h1>My Students</h1><p class="muted" style="margin-top:6px">Assigned SIT students, host company, supervisor, and deployment status.</p></div>
    <div class="chips">${["All","Ready","Pending docs","Not started"].map(c=>`<button class="chip ${f===c?"on":""}" onclick="state.filter='${c}';render()">${c}</button>`).join("")}</div>
  </section>
  <section class="card">
    <table>
      <thead><tr><th>Student</th><th>Program</th><th>Company</th><th>Supervisor</th><th>Hours</th><th>Checklist</th><th>Status</th></tr></thead>
      <tbody>${list.map(s=>`
        <tr><td><button class="name-link" onclick="openStudent(${s.id})"><span class="av">${initials(s.name)}</span>${esc(s.name)}</button></td>
        <td>${esc(s.program)}</td><td>${esc(s.company)}</td><td>${esc(s.supervisor)}</td>
        <td>${s.rendered}/${s.required} h</td><td>${s.checklist}/8</td><td>${badge(s.status)}</td></tr>`).join("")
        || `<tr><td colspan="7" class="muted">No students match your filter.</td></tr>`}
      </tbody>
    </table>
  </section>`;
}

function crHours(){
  return `
  <section class="hero"><div><h1>Student Required Hours</h1><p class="muted" style="margin-top:6px">Hours rendered against required training hours.</p></div></section>
  <section class="card">
    ${state.students.map(s=>`
      <div style="padding:16px 0;border-bottom:1px solid #E6F5FC">
        <div style="display:flex;justify-content:space-between;margin-bottom:10px">
          <b>${esc(s.name)}</b><span class="muted">${s.rendered} / ${s.required} h (${pct(s.rendered,s.required)}%)</span>
        </div>
        <div class="bar"><i data-val="${pct(s.rendered,s.required)}%" style="width:${pct(s.rendered,s.required)}%"></i></div>
      </div>`).join("")}
  </section>`;
}

function crDocReview(){
  return `
  <section class="hero"><div><h1>Document Review</h1><p class="muted" style="margin-top:6px">Approve or return submitted SIT requirements.</p></div></section>
  <section class="card">
    <table>
      <thead><tr><th>Student</th><th>Document</th><th>File</th><th>Status</th><th style="text-align:right">Action</th></tr></thead>
      <tbody>${state.docs.map(d=>`
        <tr><td>${esc(d.student)}</td><td>${esc(d.type)}</td><td><button class="name-link" onclick="openDoc(${d.id})">${icon("file",16)} ${esc(d.file)}</button></td><td>${badge(d.status)}</td>
        <td style="text-align:right">
          <button class="btn btn-ghost btn-sm" onclick="openDoc(${d.id})">Preview</button>
          <button class="btn-approve" onclick="setDoc(${d.id},'Approved')">Approve</button>
          <button class="btn-return" onclick="setDoc(${d.id},'Returned')">Return to student</button>
        </td></tr>`).join("")}
      </tbody>
    </table>
  </section>`;
}
function setDoc(id,s){ const d=state.docs.find(x=>x.id===id); if(d) d.status=s; render(); }

function crReport(){
  const S = state.students;
  const hrs = S.reduce((s,x)=>s+x.rendered,0);
  const ready = S.filter(s=>s.status==="Ready").length;
  return `
  <section class="hero"><h1>OJT Report</h1>
    <p class="muted" style="margin-top:4px">Select a student's name to open their report. Each report can be downloaded as a PDF.</p>
  </section>
  <section class="grid c-3" style="margin-bottom:20px">
    <div class="card tile"><div class="ico">${icon("users")}</div><div><div class="n">${S.length}</div><div class="l">Students</div></div></div>
    <div class="card tile"><div class="ico">${icon("clock")}</div><div><div class="n">${hrs}</div><div class="l">Total verified hours</div></div></div>
    <div class="card tile"><div class="ico">${icon("check")}</div><div><div class="n">${ready}</div><div class="l">Completed deployment</div></div></div>
  </section>
  <section class="card">
    <table>
      <thead><tr><th>Student</th><th>Company</th><th>Verified hours</th><th>Checklist</th><th>Evaluation</th><th></th></tr></thead>
      <tbody>${S.map(s=>`
        <tr>
          <td><button class="name-link" onclick="openStudent(${s.id})"><span class="av">${initials(s.name)}</span>${esc(s.name)}</button></td>
          <td>${esc(s.company)}</td>
          <td>${s.rendered}/${s.required} h</td>
          <td>${s.checklist}/8</td>
          <td>${s.rendered>=s.required?badge("Done"):badge("Pending")}</td>
          <td style="text-align:right"><button class="btn btn-ghost btn-sm" onclick="openStudent(${s.id})">View report</button></td>
        </tr>`).join("")}
      </tbody>
    </table>
  </section>`;
}

/* =========================================================
   PROFILE PAGE (all views). Dark layout modelled on the reference.
   ========================================================= */
function profileData(){
  const role = state.role;
  if(role === "student"){
    const me = state.students[0];
    const docs = studentDocsFor(me);
    const done = state.requirements.filter(r=>r.done).length, total = state.requirements.length;
    const jr = 2/3;
    return {
      name: ROLES.student.user, tag: "Student", photo: true, photoId: me.id,
      skills: ["Computer Programming","Laravel","Flutter","MySQL","Web Development"],
      positions: ["Supervised Industrial Training","On-site"],
      location: "Taguig City, PH", timezone: "UTC+8 (PHT)",
      listTitle: "Host placement",
      list: [{t: me.company, s: `Supervisor: ${me.supervisor}`, i: initials(me.company)}],
      stats: [
        {l:"Checklist", v: pct(done,total)},
        {l:"Training hours", v: pct(me.rendered,me.required)},
        {l:"Journal", v: Math.round(jr*100)}
      ],
      gauge: {l:"Overall progress", v: Math.round((pct(done,total)+pct(me.rendered,me.required))/2)},
      summary: [
        {t:"Hours verified", s:`${me.rendered} of ${me.required} hours`, i:"clock"},
        {t:"Checklist", s:`${done} of ${total} items completed`, i:"check"},
        {t:"Documents", s:`${docs.filter(d=>d.status==="Approved").length} of ${docs.length} approved`, i:"file"}
      ],
      counters: [
        {l:"Hours", v: state.logs.length},
        {l:"Journals", v: 3},
        {l:"Documents", v: docs.length},
        {l:"Checklist", v: done}
      ],
      current: {t:"Deployment checklist", s:`${done} of ${total} items completed`}
    };
  }
  if(role === "coordinator"){
    const S = state.students, n = S.length;
    const ready = S.filter(s=>s.status==="Ready").length;
    const pend = S.filter(s=>s.status==="Pending docs").length;
    const notS = S.filter(s=>s.status==="Not started").length;
    const docsWaiting = state.docs.filter(d=>d.status==="Pending"||d.status==="Submitted").length;
    const hrs = S.reduce((s,x)=>s+x.rendered,0);
    const chk = pct(S.reduce((s,x)=>s+x.checklist,0), n*8);
    return {
      name: ROLES.coordinator.user, tag: "Coordinator", photo: false,
      skills: null,
      positions: ["SIT coordination","On-campus"],
      location: "TUP-Taguig Campus", timezone: "UTC+8 (PHT)",
      listTitle: "Assigned students",
      list: S.map(s=>({t: s.name, s: s.company, i: initials(s.name)})),
      gaugeOff: true,
      stats: [
        {l:"Ready to deploy", v: pct(ready,n)},
        {l:"Checklist", v: chk},
        {l:"Documents approved", v: pct(state.docs.filter(d=>d.status==="Approved").length, state.docs.length)}
      ],
      gauge: {l:"Overall readiness", v: pct(ready,n)},
      summary: [
        {t:"Students", s:`${n} assigned`, i:"users"},
        {t:"Documents waiting", s:`${docsWaiting} for review`, i:"file"},
        {t:"Hours verified", s:`${hrs} hours`, i:"clock"}
      ],
      counters: [
        {l:"All", v:n}, {l:"Ready", v:ready}, {l:"Pending", v:pend}, {l:"Not started", v:notS}
      ],
      current: {t:"Document review", s:`${docsWaiting} documents waiting`}
    };
  }
  const co = state.students[0].company;
  const mine = state.students.filter(s=>s.company===co);
  const logsApproved = state.logs.filter(l=>l.status==="Approved").length;
  const logsPending = state.logs.filter(l=>l.status==="Pending").length;
  const returned = state.logs.filter(l=>l.status==="Returned").length;
  const hrs = mine.reduce((s,x)=>s+x.rendered,0), req = mine.reduce((s,x)=>s+x.required,0);
  const onTrack = mine.filter(s=>pct(s.rendered,s.required)>=50).length;
  return {
    name: ROLES.supervisor.user, tag: "Supervisor", photo: false,
    skills: null,
    positions: ["Company supervisor","On-site"],
    location: co, timezone: "UTC+8 (PHT)",
    listTitle: "Trainees",
    list: mine.map(s=>({t: s.name, s: `${s.rendered}/${s.required} hours`, i: initials(s.name)})),
    gaugeOff: true,
    stats: [
      {l:"Logs approved", v: pct(logsApproved, state.logs.length)},
      {l:"Hours verified", v: pct(hrs,req)},
      {l:"Trainees on track", v: pct(onTrack, mine.length)}
    ],
    gauge: {l:"Overall approval", v: pct(logsApproved, state.logs.length)},
    summary: [
      {t:"Trainees", s:`${mine.length} in ${co}`, i:"users"},
      {t:"Logs to approve", s:`${logsPending} pending`, i:"clock"},
      {t:"Returned logs", s:`${returned} returned`, i:"pen"}
    ],
    counters: [
      {l:"Trainees", v: mine.length}, {l:"Logs", v: state.logs.length}, {l:"Pending", v: logsPending}, {l:"Returned", v: returned}
    ],
    current: {t:"Logs awaiting review", s:`${logsPending} time logs to approve`}
  };
}

function profilePage(){
  const d = profileData();
  const photoSrc = d.photo ? ((state.photos||{})[d.photoId] || `assets/students/${d.photoId}.jpg`) : null;
  const arc = "M 20 120 A 100 100 0 0 1 220 120";
  const arcLen = Math.PI*100;
  const off = arcLen*(1-d.gauge.v/100);
  const rowsHTML = d.list.map(x=>`
            <div class="pf-row">
              <span class="pf-logo">${esc(x.i)}</span>
              <div><b>${esc(x.t)}</b><small>${esc(x.s)}</small></div>
            </div>`).join("");
  const assignedCard = `
        <div class="pf-card pf-assigned">
          <div class="pf-card-t">${esc(d.listTitle)}</div>
          <div class="pf-list">${rowsHTML}</div>
        </div>`;
  return `
  <div class="pf">
    <aside class="pf-left">
      <div class="pf-card pf-profile">
        <div class="pf-banner">
          <span class="pf-verified">${icon("check",14)} Verified</span>
          <div class="pf-avatar">
            ${photoSrc ? `<img src="${photoSrc}" alt="" onerror="this.remove()">` : ""}
            <span>${initials(d.name)}</span>
          </div>
        </div>
        <div class="pf-name">
          <h2>${esc(d.name)}</h2>
          <span class="pf-tag">${d.tag}</span>
        </div>
        ${d.skills ? `<div class="pf-label">Skills</div>
        <div class="pf-chips">${d.skills.map(s=>`<span class="pf-chip">${esc(s)}</span>`).join("")}</div>` : ""}
        <div class="pf-label">Position type</div>
        <div class="pf-chips">${d.positions.map(s=>`<span class="pf-chip alt">${esc(s)}</span>`).join("")}</div>
        <div class="pf-two">
          <div class="pf-tile"><span>Location</span><b>${esc(d.location)}</b></div>
          <div class="pf-tile"><span>Timezone</span><b>${esc(d.timezone)}</b></div>
        </div>
      </div>
      ${d.gaugeOff ? "" : `<div class="pf-card">
        <div class="pf-label" style="margin-top:0">${esc(d.listTitle)}</div>
        <div class="pf-list">
          ${d.list.map(x=>`
            <div class="pf-row">
              <span class="pf-logo">${esc(x.i)}</span>
              <div><b>${esc(x.t)}</b><small>${esc(x.s)}</small></div>
            </div>`).join("")}
        </div>
      </div>`}
    </aside>

    <section class="pf-right">
      <div class="pf-stats">
        ${d.stats.map(s=>`
          <div class="pf-card pf-stat">
            <div class="pf-stat-v">${s.v}<span>%</span></div>
            <div class="pf-stat-l">${esc(s.l)}</div>
          </div>`).join("")}
      </div>

      <div class="pf-grid">
        ${d.gaugeOff ? assignedCard : `        <div class="pf-card pf-gauge">
          <div class="pf-card-t">${esc(d.gauge.l)}</div>
          <svg viewBox="0 0 240 140" width="100%" aria-hidden="true">
            <path d="${arc}" fill="none" stroke="#2A2E39" stroke-width="16" stroke-linecap="round"/>
            <path d="${arc}" fill="none" stroke="#8B7CF6" stroke-width="16" stroke-linecap="round"
              stroke-dasharray="${arcLen}" stroke-dashoffset="${off}"/>
          </svg>
          <div class="pf-gauge-v">${d.gauge.v}</div>
        </div>`}
        <div class="pf-card">
          <div class="pf-card-t">Overall summary</div>
          <div class="pf-sum">
            ${d.summary.map(x=>`
              <div class="pf-sum-row">
                <span class="pf-sum-ico">${icon(x.i,18)}</span>
                <div><b>${esc(x.t)}</b><small>${esc(x.s)}</small></div>
              </div>`).join("")}
          </div>
        </div>
      </div>

      <div class="pf-card">
        <div class="pf-card-t">Current activity</div>
        <div class="pf-counters">
          ${d.counters.map((c,i)=>`
            <div class="pf-counter ${i===0?"on":""}">
              <b>${c.v}</b><span>${esc(c.l)}</span>
            </div>`).join("")}
        </div>
        <div class="pf-current">
          <b>${esc(d.current.t)}</b>
          <small>${esc(d.current.s)}</small>
        </div>
      </div>
    </section>
  </div>`;
}

/* ---------- Document preview pop-up ---------- */
function openDoc(id){ state.docPreview = id; renderModal(); }
function closeDoc(){ state.docPreview = null; renderModal(); }
function docBodyText(d){
  const s = state.students.find(x=>x.name===d.student);
  const company = s ? s.company : "the host company";
  const paras = {
    "MOA": [
      "MEMORANDUM OF AGREEMENT",
      `This agreement is made between the Technological University of the Philippines - Taguig Campus and ${company}, for the placement of ${d.student} for Supervised Industrial Training (SIT).`,
      "The host company agrees to accept the student intern for the required training hours, to assign a company supervisor, and to provide a safe working environment.",
      "The university agrees to monitor the intern through the SIT coordinator and to evaluate the training upon completion."
    ],
    "Waiver": [
      "LIABILITY WAIVER AND RELEASE",
      `I, ${d.student}, acknowledge the risks associated with on-the-job training at ${company}, and release the university and host company from liability for ordinary injuries arising from the training.`,
      "I agree to follow the safety rules of the host company and to report any incident immediately to my supervisor and coordinator.",
      "Signed by the student and the parent or guardian."
    ],
    "Resume": [
      "CURRICULUM VITAE",
      `${d.student}`,
      "Bachelor of Technical-Vocational Teacher Education, specialization in Information and Communication Technology - Computer Programming.",
      "Skills: Laravel, MySQL, Flutter, HTML, CSS, JavaScript. Projects: InternLink, a digital platform for SIT management."
    ],
    "SIT clearance": [
      "SIT CLEARANCE",
      `${d.student} has been cleared by the SIT coordinator to proceed to deployment, subject to the approval of the host company.`,
      "All pre-deployment requirements listed in the checklist must be complete before the first time log."
    ],
    "Endorsement": [
      "ENDORSEMENT LETTER",
      `The College of Education and Science endorses ${d.student} to ${company} for Supervised Industrial Training.`,
      "The endorsement is valid for the current school year."
    ]
  };
  return paras[d.type] || [d.type, `Document submitted by ${d.student}.`];
}
function setDocFile(id, e){
  const f = e.target.files[0]; if(!f) return;
  const r = new FileReader();
  r.onload = () => { state.docFiles = {...(state.docFiles||{}), [id]: { url:r.result, type:f.type }}; renderModal(); };
  r.readAsDataURL(f);
}
function docPreviewHTML(){
  const d = state.docs.find(x=>x.id===state.docPreview);
  if(!d) return "";
  const uploaded = (state.docFiles||{})[d.id];
  let view;
  if(uploaded && uploaded.type === "application/pdf"){
    view = `<iframe class="doc-frame" src="${uploaded.url}" title="${esc(d.file)}"></iframe>`;
  } else if(uploaded && uploaded.type.startsWith("image/")){
    view = `<div class="doc-img"><img src="${uploaded.url}" alt="${esc(d.file)}"></div>`;
  } else {
    view = `<article class="doc-page">
      ${docBodyText(d).map((p,i)=> i===0 ? `<h3>${esc(p)}</h3>` : `<p>${esc(p)}</p>`).join("")}
      <p class="doc-sign">Submitted by ${esc(d.student)} on Nov 16, 2026</p>
    </article>`;
  }
  return `
  <div class="modal-back" onclick="if(event.target===this)closeDoc()">
    <div class="modal doc-modal" role="dialog" aria-modal="true" aria-label="Document preview">
      <div class="m-head doc-head">
        <span class="doc-ico">${icon("file",22)}</span>
        <div class="m-id">
          <h2>${esc(d.type)}</h2>
          <div class="muted">${esc(d.student)} &middot; ${esc(d.file)}</div>
        </div>
        ${badge(d.status)}
        <button class="round" title="Close" onclick="closeDoc()">${icon("close")}</button>
      </div>
      <div class="doc-view">${view}</div>
      <div class="m-foot doc-foot">
        <label class="btn btn-ghost btn-sm">${icon("upload",16)} Open real file
          <input type="file" accept="application/pdf,image/*" hidden onchange="setDocFile(${d.id},event)">
        </label>
        <span class="doc-spacer"></span>
        <button class="btn btn-return" onclick="setDoc(${d.id},'Returned');closeDoc()">Return to student</button>
        <button class="btn btn-approve" onclick="setDoc(${d.id},'Approved');closeDoc()">Approve</button>
      </div>
    </div>
  </div>`;
}

/* ---------- Student report pop-up ---------- */
function studentInfo(s){
  const slug = s.name.toLowerCase().replace(/[^a-z ]/g,"").trim().split(" ").join(".");
  return { no:`TUPT-20-${String(s.id-1).padStart(4,"0")}`, email:`${slug}@tup.edu.ph`, phone:`+63 917 000 00${s.id}` };
}
function studentLogsFor(s){ return s.id===1 ? state.logs : []; }   /* sample data: only the first student has logs yet */
function studentDocsFor(s){ return state.docs.filter(d=>d.student===s.name); }

function openStudent(id){ state.modal = { id, tab:"overview" }; renderModal(); }
function closeStudent(){ state.modal = null; renderModal(); }
function setModalTab(t){ if(state.modal){ state.modal.tab = t; renderModal(); } }
function renderModal(){ const r=$("#modalRoot"); if(r) r.innerHTML = state.docPreview ? docPreviewHTML() : (state.modal ? studentModalHTML() : ""); }
document.addEventListener("keydown", e=>{ if(e.key!=="Escape") return; if(state.docPreview) closeDoc(); else if(state.modal) closeStudent(); });

function studentModalHTML(){
  const s = state.students.find(x=>x.id===state.modal.id);
  if(!s) return "";
  const info = studentInfo(s), logs = studentLogsFor(s), docs = studentDocsFor(s);
  const left = s.required - s.rendered, tab = state.modal.tab;
  const photo = (state.photos||{})[s.id] || `assets/students/${s.id}.jpg`;
  const tile = (l,v) => `<div class="m-tile"><span>${l}</span><b>${v}</b></div>`;
  const tabs = [["overview","Overview"],["hours","Time logs"],["docs","Documents"],["eval","Evaluation"]];

  let body = "";
  if(tab==="overview"){
    body = `
      <div class="m-stats">
        ${tile("Verified hours", `${s.rendered} h`)}
        ${tile("Hours remaining", `${left} h`)}
        ${tile("Checklist", `${s.checklist}/8`)}
        ${tile("Documents approved", `${docs.filter(d=>d.status==="Approved").length}/${docs.length}`)}
      </div>
      <h3 class="m-h">Training progress</h3>
      <div class="m-progress"><div class="m-track"><div class="m-fill" style="width:${pct(s.rendered,s.required)}%"></div></div>
        <span>${pct(s.rendered,s.required)}% of ${s.required} required hours</span></div>`;
  } else if(tab==="hours"){
    body = logs.length ? `
      <table><thead><tr><th>Date</th><th>Time in</th><th>Time out</th><th>Hours</th><th>Location</th><th>Status</th></tr></thead>
      <tbody>${logs.map(l=>`<tr><td>${l.date}</td><td>${l.in}</td><td>${l.out}</td><td>${l.hours.toFixed(1)}</td><td>${badge(l.gps)}</td><td>${badge(l.status)}</td></tr>`).join("")}</tbody></table>`
      : `<div class="m-empty">No time logs for this student in the sample data yet.</div>`;
  } else if(tab==="docs"){
    body = docs.length ? `
      <table><thead><tr><th>File</th><th>Type</th><th>Status</th></tr></thead>
      <tbody>${docs.map(d=>`<tr><td>${esc(d.file)}</td><td>${esc(d.type)}</td><td>${badge(d.status)}</td></tr>`).join("")}</tbody></table>`
      : `<div class="m-empty">No documents submitted yet.</div>`;
  } else {
    body = `<div class="m-empty"><p style="margin-bottom:10px">Evaluation status: ${s.rendered>=s.required?badge("Done"):badge("Pending")}</p>
      <p>The supervisor completes the competency evaluation at the end of the training period.</p></div>`;
  }

  return `
  <div class="modal-back" onclick="if(event.target===this)closeStudent()">
    <div class="modal" role="dialog" aria-modal="true" aria-label="Student report">
      <div class="m-banner">
        <svg viewBox="0 0 800 110" preserveAspectRatio="none" aria-hidden="true">
          <circle cx="620" cy="150" r="110" fill="none" stroke="#0EA5E9" stroke-width="10" opacity=".35"/>
          <circle cx="700" cy="170" r="70" fill="none" stroke="#38BDF8" stroke-width="8" opacity=".3"/>
        </svg>
      </div>
      <div class="m-head">
        <div class="m-avatar">
          <img src="${photo}" alt="" onerror="this.remove()">
          <span>${initials(s.name)}</span>
        </div>
        <div class="m-id">
          <h2>${esc(s.name)}</h2>
          <div class="muted">${info.no} ${esc(s.program)}</div>
        </div>
        ${badge(s.status)}
        <button class="round" title="Close" onclick="closeStudent()">${icon("close")}</button>
      </div>
      <div class="m-info">
        <div class="m-tile"><span>Company</span><b>${esc(s.company)}</b></div>
        <div class="m-tile"><span>Supervisor</span><b>${esc(s.supervisor)}</b></div>
        <div class="m-tile"><span>Email</span><b>${esc(info.email)}</b></div>
        <div class="m-tile"><span>Phone</span><b>${esc(info.phone)}</b></div>
      </div>
      <div class="m-tabs">${tabs.map(([k,l])=>`<button class="m-tab ${tab===k?"on":""}" onclick="setModalTab('${k}')">${l}</button>`).join("")}</div>
      <div class="m-body">${body}</div>
      <div class="m-foot">
        <button class="btn btn-ghost" onclick="closeStudent()">Close</button>
        <button class="btn btn-primary" onclick="downloadStudentPDF(${s.id})">${icon("download")} Download PDF</button>
      </div>
    </div>
  </div>`;
}

/* ---------- PDF export (self-contained, no external library) ---------- */
function pdfText(t){
  return String(t).replace(/[^\x20-\x7E]/g,"-").replace(/\\/g,"\\\\").replace(/\(/g,"\\(").replace(/\)/g,"\\)");
}
function buildPDF(pages){
  const n = pages.length;
  const objs = [];
  objs[1] = "<< /Type /Catalog /Pages 2 0 R >>";
  objs[2] = `<< /Type /Pages /Kids [${pages.map((_,i)=>`${5+2*i} 0 R`).join(" ")}] /Count ${n} >>`;
  objs[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
  objs[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
  pages.forEach((content,i)=>{
    const pn = 5+2*i, cn = 6+2*i;
    objs[pn] = `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents ${cn} 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>`;
    objs[cn] = `<< /Length ${content.length} >>\nstream\n${content}\nendstream`;
  });
  let out = "%PDF-1.4\n";
  const offs = [];
  for(let i=1;i<objs.length;i++){ offs[i] = out.length; out += `${i} 0 obj\n${objs[i]}\nendobj\n`; }
  const xref = out.length;
  out += `xref\n0 ${objs.length}\n0000000000 65535 f \n`;
  for(let i=1;i<objs.length;i++) out += `${String(offs[i]).padStart(10,"0")} 00000 n \n`;
  out += `trailer\n<< /Size ${objs.length} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`;
  return out;
}
function downloadStudentPDF(id){
  const s = state.students.find(x=>x.id===id);
  if(!s) return;
  const info = studentInfo(s), logs = studentLogsFor(s), docs = studentDocsFor(s);
  const pages = [];
  let ops = [], y = 0;
  const DARK = "0.06 0.13 0.2", MUTED = "0.25 0.35 0.43", WHITE = "1 1 1", PALE = "0.92 0.97 1";
  const T = (x,yy,size,text,o={}) => ops.push(`${o.color||DARK} rg BT /${o.bold?"F2":"F1"} ${size} Tf ${x} ${yy} Td (${pdfText(text)}) Tj ET`);
  const R = (x,yy,w,h,color) => ops.push(`${color} rg ${x} ${yy} ${w} ${h} re f`);
  const newPage = () => { pages.push(ops.join("\n")); ops = []; y = 728; };
  const ensure = h => { if(y - h < 60) newPage(); };

  // Page 1 header
  R(40,700,532,64,"0.12 0.23 0.32");
  T(56,733,18,"OJT Student Report",{bold:true,color:WHITE});
  T(56,716,10,"InternLink | TUP-Taguig Supervised Industrial Training",{color:"0.85 0.93 0.98"});
  y = 672;
  T(40,y,16,s.name,{bold:true}); y -= 18;
  T(40,y,10,`Student no: ${info.no}    Program: ${s.program}`,{color:MUTED}); y -= 14;
  T(40,y,10,`Company: ${s.company}    Supervisor: ${s.supervisor}`,{color:MUTED}); y -= 14;
  T(40,y,10,`Email: ${info.email}    Phone: ${info.phone}`,{color:MUTED}); y -= 26;

  // Summary tiles
  const tiles = [["Verified hours", `${s.rendered} h`],["Hours remaining", `${s.required - s.rendered} h`],["Checklist", `${s.checklist}/8`],["Status", s.status]];
  tiles.forEach(([l,v],i)=>{
    const x = 40 + i*138;
    R(x,y-48,127,54,PALE);
    T(x+10,y-18,9,l,{color:MUTED});
    T(x+10,y-38,14,v,{bold:true});
  });
  y -= 76;

  // Time logs
  T(40,y,12,"Time logs",{bold:true}); y -= 18;
  const cols = [40,130,190,250,300,470];
  const heads = ["Date","Time in","Time out","Hours","Location","Status"];
  const row = (vals, bold) => {
    vals.forEach((v,i)=>T(cols[i],y,9,v,{bold}));
    y -= 16;
  };
  R(40,y-4,532,18,"0.85 0.94 0.98");
  row(heads, true);
  if(logs.length){
    logs.forEach(l=>{ ensure(18); row([l.date,l.in,l.out,l.hours.toFixed(1),l.gps,l.status], false); });
  } else {
    ensure(18); T(40,y,9,"No time logs recorded yet.",{color:MUTED}); y -= 16;
  }
  y -= 14;

  // Documents
  ensure(60);
  T(40,y,12,"Documents",{bold:true}); y -= 18;
  if(docs.length){
    docs.forEach(d=>{ ensure(16); T(40,y,9,d.file); T(300,y,9,d.type); T(470,y,9,d.status); y -= 16; });
  } else {
    T(40,y,9,"No documents submitted yet.",{color:MUTED}); y -= 16;
  }
  y -= 14;

  // Evaluation
  ensure(40);
  T(40,y,12,"Evaluation",{bold:true}); y -= 18;
  T(40,y,9,`Status: ${s.rendered>=s.required?"Done":"Pending"}. Completed by the supervisor after the training period.`,{color:MUTED});

  // Footer
  const date = new Date().toLocaleDateString("en-US",{month:"long",day:"numeric",year:"numeric"});
  T(40,36,8,`Generated on ${date} by InternLink`,{color:MUTED});
  pages.push(ops.join("\n"));

  const blob = new Blob([buildPDF(pages)], {type:"application/pdf"});
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = `OJT_Report_${s.name.replace(/ /g,"_")}.pdf`;
  document.body.appendChild(a);
  a.click();
  setTimeout(()=>{ URL.revokeObjectURL(a.href); a.remove(); }, 1000);
}

/* =========================================================
   SUPERVISOR PAGES
   ========================================================= */
function svApprovals(){
  return `
  <section class="hero"><div><h1>Time Log Approval</h1><p class="muted" style="margin-top:6px">Review GPS and photo stamped logs before approving hours.</p></div></section>
  <div class="notice" style="margin-bottom:20px">Entries logged outside the host site cannot be approved directly. Return them to the student with a remark.</div>
  <section class="card">
    <table>
      <thead><tr><th>Date</th><th>Time in / out</th><th>Hours</th><th>Location</th><th>Photo</th><th>Status</th><th style="text-align:right">Action</th></tr></thead>
      <tbody>${state.logs.map(l=>`
        <tr><td>${l.date}</td><td>${l.in} / ${l.out}</td><td>${l.hours.toFixed(1)}</td>
        <td>${badge(l.gps)}</td><td>${l.photo?icon("check"):"—"}</td><td>${badge(l.status)}</td>
        <td style="text-align:right">
          <button class="btn-approve" onclick="setLog(${l.id},'Approved')">Approve</button>
          <button class="btn-return" onclick="setLog(${l.id},'Returned')">Return</button>
        </td></tr>`).join("")}
      </tbody>
    </table>
  </section>`;
}
function setLog(id,s){ const l=state.logs.find(x=>x.id===id); if(l) l.status=s; render(); }

function svCompany(){
  const c=state.students[0];
  return `
  <section class="hero"><div><h1>Company Profile</h1><p class="muted" style="margin-top:6px">Information on file for the host company.</p></div>
    <button class="btn btn-primary" onclick="alert('Edit mode enabled')">Edit profile</button></section>
  <section class="card">
    <div class="form2">
      <div class="field"><label>Company name</label><input value="${esc(c.company)}" readonly></div>
      <div class="field"><label>Supervisor</label><input value="${esc(c.supervisor)}" readonly></div>
      <div class="field"><label>Contact email</label><input value="supervisor@company.ph" readonly></div>
      <div class="field"><label>Contact number</label><input value="+63 917 000 0000" readonly></div>
      <div class="field" style="grid-column:span 2"><label>Address</label><input value="Taguig City, Metro Manila" readonly></div>
    </div>
  </section>`;
}

/* =========================================================
   SHARED: MESSAGES
   ========================================================= */
function messagesPage(){
  return `
  <section class="hero"><div><h1>Messages</h1><p class="muted" style="margin-top:6px">Direct messages between students, supervisors, and coordinators.</p></div></section>
  <section class="card chat">
    <div>
      <div class="convo on"><span class="av" style="background:rgba(255,255,255,.25);color:#fff">SC</span><div><b>SIT Coordinator</b><br><small>Online</small></div></div>
      <div class="convo"><span class="av">RM</span><div><b>Engr. R. Mendoza</b><br><small class="muted">Supervisor</small></div></div>
      <div class="convo"><span class="av">JD</span><div><b>Juan Dela Cruz</b><br><small class="muted">Student</small></div></div>
    </div>
    <div class="thread">
      <div class="msgs">${state.chat.map(m=>`<div class="msg ${m.me?"me":""}"><small>${esc(m.who)} | ${m.time}</small>${esc(m.text)}</div>`).join("")}</div>
      <div class="compose">
        <input id="chatInput" placeholder="Type a message..." onkeydown="if(event.key==='Enter')sendMsg()">
        <button class="btn btn-primary" onclick="sendMsg()">Send</button>
      </div>
    </div>
  </section>`;
}
function sendMsg(){
  const i=$("#chatInput"); const t=i.value.trim(); if(!t) return;
  state.chat.push({who:"Me", text:t, me:true, time:new Date().toLocaleTimeString([],{hour:"numeric",minute:"2-digit"})});
  render();
}

/* =========================================================
   TIME TRACKER (student dashboard). Uses browser GPS when allowed.
   ========================================================= */
function fmt(sec){
  return [Math.floor(sec/3600),Math.floor((sec%3600)/60),sec%60].map(v=>String(v).padStart(2,"0")).join(":");
}
function tick(){
  const t=state.timer;
  t.elapsed=Math.floor((Date.now()-t.start)/1000)+t.base;
  const c=$("#clock"); if(!c) return;
  c.textContent=fmt(t.elapsed);
  $("#ringArc").setAttribute("stroke-dashoffset", String(578*(1-(t.elapsed%3600)/3600)));
}
function setGpsText(){ const g=$("#gpsNote"); if(g) g.innerHTML=`GPS: ${esc(state.gps)}<br>Photo required at time in and time out`; }
function captureGPS(){
  if(!navigator.geolocation){ state.gps="Unavailable on this device"; setGpsText(); return; }
  navigator.geolocation.getCurrentPosition(
    p=>{ state.gps=`Captured (${p.coords.latitude.toFixed(5)}, ${p.coords.longitude.toFixed(5)})`; setGpsText(); },
    ()=>{ state.gps="Permission denied"; setGpsText(); }
  );
}
function toggleTimer(){
  const t=state.timer;
  if(!t.running){
    t.running=true; t.start=Date.now(); t.base=t.elapsed||0;
    t.id=setInterval(tick,1000); captureGPS();
    if($("#playBtn")) $("#playBtn").innerHTML=icon("record");
    if($("#clockLabel")) $("#clockLabel").textContent="Clocked in";
  } else {
    t.running=false; clearInterval(t.id);
    t.elapsed=Math.floor((Date.now()-t.start)/1000)+t.base;
    if($("#playBtn")) $("#playBtn").innerHTML=icon("play");
    if($("#clockLabel")) $("#clockLabel").textContent="Paused";
  }
}
function saveTimeLog(){
  const t=state.timer;
  if(t.elapsed<60){ alert("Clock in for at least one minute before saving a time log."); return; }
  const hrs=+(t.elapsed/3600).toFixed(1), now=new Date();
  state.logs.unshift({ id:Date.now(),
    date:now.toLocaleDateString("en-US",{month:"short",day:"numeric",year:"numeric"}),
    in:"—", out:now.toLocaleTimeString([],{hour:"2-digit",minute:"2-digit"}),
    hours:hrs, gps: state.gps.startsWith("Captured")?"Verified (host site)":"Outside host site",
    photo:true, status:"Pending" });
  clearInterval(t.id); t.running=false; t.elapsed=0; t.base=0;
  alert(`Time log saved: ${hrs} h. It is now waiting for supervisor approval.`);
  render();
}

/* ---------------- Init ---------------- */
switchRole(window.INTERNLINK_ROLE);