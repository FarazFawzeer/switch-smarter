# Switch Smarter — Showcase Website Brief

> Paste this into a new chat to build the marketing / showcase website for the system.

---

## 1. What the product is

**Switch Smarter** (also shown as **SWITCH CMMS — Smarter Maintenance, Better Operations**) is a web-based
maintenance management system (CMMS) built for **elevator, escalator and travelator maintenance companies**.

It replaces paper job cards, WhatsApp updates and Excel sheets with one system that connects the
**office** (managers, engineers, supervisors, store) and the **field** (technicians on their phones).

- **Who buys it:** lift / escalator maintenance contractors, facility-management companies, building owners with in-house lift teams.
- **Where it is used today:** Qatar (Asia/Qatar time zone, Friday weekly off, QAR currency) — works for any region.
- **How it runs:** in the browser — desktop for the office, mobile web app for technicians. No app-store install needed.

**One-line pitch:**
*Every lift, every visit, every technician — scheduled, tracked and proven in one place.*

**Problems it solves**
- PPM visits missed or forgotten → automatic monthly schedules per unit.
- No proof the technician was on site → GPS check-in / check-out, photo and customer signature.
- Breakdowns reported by phone and lost → every breakdown logged with cause, team and elevator status.
- Shut-down elevators not followed up → a live priority list of every elevator that is down.
- Timesheets and overtime calculated by hand → automatic Normal / Overtime / Holiday hours with a 3-step approval.
- Spare parts issued without records → Material Requests (MRN) with approval, stock deduction and cost per project.
- Managers can't see what is happening now → live dashboard of today's work.

---

## 2. Users and roles

| Role | What they do in the system |
|---|---|
| **Super Admin / Admin** | Full control, users & access, settings, holidays |
| **Manager** | Sees everything, final timesheet approval, approves material requests |
| **Engineer** | Owns routes and projects, manages supervisors, approves timesheets, can close jobs, raises material requests |
| **Supervisor** | Leads a team of technicians, first-level timesheet & leave approval, raises material requests |
| **Technician** | Uses the mobile app: starts/finishes jobs on site with GPS, photos, signature |
| **Storekeeper** | Manages inventory, receives stock, issues approved parts |

Team hierarchy: **Manager → Engineers → Supervisors → Technicians**, colour-coded
(Engineer blue · Supervisor orange · Technician teal).
Technicians can be marked **PPM**, **Breakdown & Repair**, or **Both**.

---

## 3. Feature list (for the website's feature sections)

### Master List — projects & units
- All projects (contracts) with location, type, contract dates, route, engineer.
- Every unit: ID, unit no., type (**Elevator, Escalator, Travelator, Dumbwaiter**), speed, capacity, brand, model.
- **Excel import** of the whole master list with a downloadable template.
- Contract renewal, list and grid views, filter on every column.

### PPM Scheduling (Preventive Maintenance)
- Generates monthly PPM visits per unit automatically from the contract start date.
- Routes: work is organised by route; pick a route to see its schedule.
- Calendar view of all visits; reschedule, unschedule, assign technician.
- **Holiday & leave warnings**: visits falling on a public holiday, Friday or the technician's approved leave are flagged.

### Breakdown, Repair & Casual Jobs (Work Orders)
- Log breakdowns with cause, description, technician team (main technician + helpers).
- Repair jobs and quoted **Casual Jobs** (quotation, PO status, material status, site status).
- Elevator left **Working** or **Shut down** recorded at closure.
- Office can **mark a job completed** when the technician forgot (engineer/supervisor of that team), fully logged.

### Shutdown Units
- Live priority list of every elevator currently shut down: since when, how long, reason, route, engineer.
- One-click "Mark Working".

### Technician Mobile App
- Today's jobs, schedule, browse jobs, search any unit.
- **Start job with GPS location**, save progress, **complete with photo + customer signature**.
- Must be near the start location to complete (anti-fake check).
- Works on weak mobile data: GPS warm-up, photo compression before upload, clear error messages.
- Leave requests and own timesheet.

### Timesheets & Attendance
- Automatic **Normal Time, Overtime and HOT (holiday overtime)** per day, based on shifts
  (Morning 8am–5pm, Evening 4pm–1am, Night 11pm–8am — overnight shifts handled).
- **3-step approval:** Supervisor → Engineer → Manager, bulk approve.
- Manual timesheet correction with reason and full audit log.
- Working-hours chart per technician, leave days shaded.
- **Idle / Travel Time:** time between one job and the next (e.g. job 8–10, next job 12–2 → 2h idle/travel), per technician per day.
- Leave requests with approval; holidays calendar.

### Stores & Material Requests (MRN)
- Inventory item master: code, part name, category, brand, part no., unit, cost, min stock, location.
- Receive stock (GRN/PO ref), stock count correction, full stock history per item.
- **Material Request flow:** Engineer/Supervisor requests a part for a unit → Manager approves (MRN number) → Storekeeper issues → stock reduced and **cost charged to the project**.
- Timeline of who requested, approved and issued, and stock before → after.
- Low-stock alerts, store analytics: monthly material cost, cost by project, most-used parts, reorder list.

### Dashboard
- KPIs: projects, units, breakdowns (vs last month), shutdown units (priority), casual jobs, repairs.
- Units by equipment type, units by engineer, breakdown calendar.
- **Live Maintenance Activity** — who is working right now, on which unit, how long.
- Idle / travel time today, technicians on leave.
- Breakdown summary chart by cause per day.

### Platform & UX
- Clean modern UI, **light and dark mode**, mobile friendly.
- Filters built into every table column heading.
- Role-based access — each person sees only their pages.
- Notifications for shutdowns, open breakdowns, pending leave, material requests, low stock.
- Audit trails for timesheet corrections, job completions and stock movements.

---

## 4. Suggested website structure

1. **Hero** — headline, one-line pitch, two buttons: *Request a Demo* · *See Features*. Large dashboard screenshot.
2. **Problem → Solution strip** — 3–4 pain points with the fix (paper job cards, missed PPM, unknown site presence, manual overtime).
3. **How it works** — 4 steps: Set up projects & units → Auto-schedule PPM → Technicians work on mobile → Managers see live dashboard & reports.
4. **Feature sections** (alternating screenshot left/right): Scheduling · Work Orders & Shutdowns · Technician App · Timesheets & Idle Time · Stores & MRN · Dashboard.
5. **Technician mobile showcase** — phone mock-ups: job list, GPS start, photo + signature.
6. **Roles** — cards for Manager / Engineer / Supervisor / Technician / Storekeeper: "what you get".
7. **Benefits / outcomes** — no missed visits, proof of work, accurate overtime, parts cost per project, real-time visibility. (Use qualitative wording unless you have real numbers.)
8. **Equipment covered** — Elevators, Escalators, Travelators, Dumbwaiters.
9. **Security & reliability** — role-based access, audit logs, hosted in the cloud, data export (Excel/CSV).
10. **FAQ** — "Do technicians need an app?" (no, browser), "Can we import our existing list?" (yes, Excel), "Does it work on low mobile data?" (yes), "Can it match our approval process?".
11. **Call to action / contact** — demo request form (name, company, phone, email, number of units).
12. **Footer** — logo, contact, links.

**Screenshots to capture from the live system:** Dashboard (light + dark), Master List, Scheduling calendar,
Breakdown list with column filters, Shutdown Units, Technician mobile screens, Timesheet chart,
Idle/Travel report, Material Request timeline, Store analytics, Team organisation chart.
Use demo data — never real client names or personal details.

---

## 5. Brand & design direction

- **Brand colours (from the product):**
  - Deep navy `#102436` (sidebar) / `#0F1720` (dark background)
  - Primary green `#1C8C6C` → `#23A07D` gradient (active / call-to-action)
  - Accent blue `#2E6BD8`, warning orange `#E8890C`, alert red `#D64545`
  - Light background `#F4F6FA`, text `#16233B`
- **Typography:** Roboto (used in the app) or Inter; bold headlines, generous spacing.
- **Logo files:** `public/images/switch-logo-light.png`, `public/images/switch-mark.png`.
- **Style:** clean, professional, lots of white space, real product screenshots in device frames, subtle motion only.
