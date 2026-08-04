# 📅 FitTrack – Day-by-Day Implementation & Execution Roadmap
**Module:** CST 226-2 Web Application Development (Group Project - 7 Members)  
**Timeline:** 21-Day Sprint (3 Weeks to High-Distinction Delivery)  
**Tech Stack:** PHP 8+ (OOP), MySQL, HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js, SweetAlert2  

---

## 🎯 High-Level Sprint Schedule Overview

| Sprint / Phase | Days | Focus Area | Key Deliverable |
|---|---|---|---|
| **Phase 1: Architecture & Foundation** | Day 01 – Day 03 | Database, Core Config, Base Classes, UI Layout | Working DB & Shell Dashboard Layout |
| **Phase 2: Auth & Access Control** | Day 04 – Day 05 | Login, RBAC, Sessions, Security Helpers | Secure multi-role authentication |
| **Phase 3: Core Business MVP** | Day 06 – Day 10 | Members, Plans, Subscriptions, Payments | Full Membership & Billing cycle |
| **Phase 4: Operations & Smart Modules** | Day 11 – Day 15 | Attendance, Class Scheduling, Equipment Log | Check-ins, Conflict detection, Maintenance |
| **Phase 5: Analytics & Reporting** | Day 16 – Day 18 | Executive Dashboard, Chart.js, PDF Invoices | Interactive Visuals & Printable Reports |
| **Phase 6: Hardening, Testing & Viva Prep**| Day 19 – Day 21 | Security Audit, Bug Squashing, Presentation | Ready-to-demo System + Complete Docs |

---

# 🚀 PHASE 1: Architecture & Core Foundation (Days 01 – 03)

### 📌 Day 01: Project Setup & Database Schema Design
* **Goal:** Create repository structure, config constants, and normalized MySQL schema.
* **Tasks:**
  1. Setup folder hierarchy (`config/`, `classes/`, `controllers/`, `views/`, `includes/`, `assets/`, `uploads/`).
  2. Write `database/schema.sql` (14 normalized tables with strict foreign keys & cascading rules).
  3. Prepare `database/seed.sql` with realistic mock data (Admin user, Sample Plans, Equipment, Trainers).
* **Key Files:**
  * `database/schema.sql`
  * `database/seed.sql`
  * `config/config.php` (DB credentials, base URL, session config)
* **Team Allocation:**
  * **Lead / Member 1:** Schema creation & seed data.
  * **Member 7:** Folder structure & Git repo initialization.

---

### 📌 Day 02: OOP Database Layer & Helper Utilities
* **Goal:** Build reusable, secure Database and utility classes.
* **Tasks:**
  1. Implement `classes/Database.php` using PDO Singleton Pattern with error mode `ERRMODE_EXCEPTION`.
  2. Implement `includes/functions.php` (Sanitization, CSRF token generator/validator, Flash messages, URL redirect helper).
  3. Write test script to verify successful database connection & PDO prepared statements.
* **Key Files:**
  * `classes/Database.php`
  * `includes/functions.php`
  * `includes/csrf.php`
* **Team Allocation:**
  * **Member 1:** `Database.php` & PDO query helper wrapper.
  * **Member 7:** CSRF & helper utility functions.

---

### 📌 Day 03: Master Layout & Modern UI Theme
* **Goal:** Create a responsive, sleek master layout for all internal pages.
* **Tasks:**
  1. Create modular template includes: `includes/header.php`, `includes/sidebar.php`, `includes/navbar.php`, `includes/footer.php`.
  2. Integrate Bootstrap 5, FontAwesome icons, SweetAlert2, and Google Fonts (`Inter` / `Outfit`).
  3. Build dark/light mode toggle or modern dark-accent gym theme.
  4. Ensure sidebar highlights active menu based on current page.
* **Key Files:**
  * `includes/header.php`, `includes/sidebar.php`, `includes/navbar.php`, `includes/footer.php`
  * `assets/css/style.css`
  * `assets/js/main.js`
* **Team Allocation:**
  * **Member 7 & Member 2:** Master layout, responsive CSS, and SweetAlert2 integration.

---

# 🔐 PHASE 2: Authentication & Access Control (Days 04 – 05)

### 📌 Day 04: Authentication Engine & Login System
* **Goal:** Secure login/logout flow with password hashing & session management.
* **Tasks:**
  1. Create `classes/Auth.php` and `classes/User.php`.
  2. Build `views/auth/login.php` with modern gym branding and floating input fields.
  3. Implement `controllers/AuthController.php` (Verify `password_verify()`, establish session, prevent session fixation).
  4. Implement `views/auth/logout.php` (Secure session destruction).
* **Key Files:**
  * `classes/Auth.php`
  * `controllers/AuthController.php`
  * `views/auth/login.php`
* **Team Allocation:**
  * **Member 1:** Backend auth logic & session security.
  * **Member 7:** Login UI design & client-side validation.

---

### 📌 Day 05: Role-Based Access Control (RBAC) & Activity Logger
* **Goal:** Enforce route-level permissions (Admin, Receptionist, Trainer) and user audit trail.
* **Tasks:**
  1. Implement `includes/auth_guard.php` (Redirect unauthenticated users & enforce role permissions).
  2. Implement `classes/ActivityLog.php` to log important actions (e.g., "User X registered Member Y", "Payment #123 created").
  3. Create `views/profile.php` for password changes and profile updates.
* **Key Files:**
  * `includes/auth_guard.php`
  * `classes/ActivityLog.php`
  * `views/profile.php`
* **Team Allocation:**
  * **Member 1:** RBAC guard middleware & Activity Logger class.
  * **Member 3:** Profile settings & password change handlers.

---

# 💳 PHASE 3: Core Business MVP (Days 06 – 10)

### 📌 Day 06: Membership Plans Module
* **Goal:** Full CRUD for Gym Membership packages.
* **Tasks:**
  1. Create `classes/MembershipPlan.php`.
  2. Implement `views/plans/index.php` (List active plans in modern card/table layout).
  3. Implement `views/plans/create.php`, `views/plans/edit.php`, and delete action.
  4. Implement validation (Plan name unique, duration in days/months, positive price).
* **Key Files:**
  * `classes/MembershipPlan.php`
  * `controllers/PlanController.php`
  * `views/plans/*.php`
* **Team Allocation:**
  * **Member 3:** MembershipPlan model & CRUD controller.

---

### 📌 Day 07: Member Registration & Profile (Part 1)
* **Goal:** Member data collection, emergency contacts, fitness goals, and photo upload.
* **Tasks:**
  1. Create `classes/Member.php`.
  2. Build `views/members/create.php` with multi-section form (Personal details, Emergency contact, Health info).
  3. Implement secure image upload handler in `controllers/MemberController.php` (File type MIME verification, unique file renaming).
  4. Real-time JavaScript BMI Calculator on height/weight input.
* **Key Files:**
  * `classes/Member.php`
  * `controllers/MemberController.php`
  * `views/members/create.php`
  * `assets/js/bmi-calculator.js`
* **Team Allocation:**
  * **Member 2:** Member class, create form & BMI logic.

---

### 📌 Day 08: Member Directory, Search & Profile View (Part 2)
* **Goal:** Interactive member table, live search/filtering, and detailed 360° member profile.
* **Tasks:**
  1. Implement `views/members/index.php` with DataTable pagination, search by NIC/phone/name, status filter (Active, Expired, Inactive).
  2. Implement `views/members/view.php` (Tabbed profile: Overview, Active Plan, Attendance History, Payment History).
  3. Implement `views/members/edit.php` & Soft-delete/deactivate handler.
* **Key Files:**
  * `views/members/index.php`
  * `views/members/view.php`
  * `views/members/edit.php`
* **Team Allocation:**
  * **Member 2:** Member list, search filters, and profile view.

---

### 📌 Day 09: Subscriptions & Membership Status Engine
* **Goal:** Assigning plans to members, auto-calculating start/end dates, renewals.
* **Tasks:**
  1. Create `classes/Membership.php`.
  2. Implement Plan Assignment Modal/Form (`views/memberships/assign.php`).
  3. Implement Renewal Logic (Extend expiration date from current end date or today).
  4. Create automatic status check logic (Sets status to `Expired` if `end_date < CURDATE()`).
* **Key Files:**
  * `classes/Membership.php`
  * `controllers/MembershipController.php`
  * `views/memberships/index.php`
* **Team Allocation:**
  * **Member 3:** Membership subscription logic, expiry calculations & renewal workflow.

---

### 📌 Day 10: Payment Processing & Invoicing Module
* **Goal:** Record payments, calculate outstanding balances, and generate printable receipts.
* **Tasks:**
  1. Create `classes/Payment.php`.
  2. Build `views/payments/create.php` (Select member, select subscription, enter amount, payment method).
  3. Implement transaction safety (`beginTransaction`, `commit`, `rollBack` on database).
  4. Build printable, clean invoice receipt view (`views/payments/invoice.php`).
* **Key Files:**
  * `classes/Payment.php`
  * `controllers/PaymentController.php`
  * `views/payments/index.php`
  * `views/payments/invoice.php`
* **Team Allocation:**
  * **Member 4:** Payment transactions, invoice generator & balance calculation.

---

# ⚙️ PHASE 4: Operations & Smart Scheduling (Days 11 – 15)

### 📌 Day 11: Quick Attendance Check-in System
* **Goal:** Rapid member check-in terminal with instant status verification.
* **Tasks:**
  1. Create `classes/Attendance.php`.
  2. Build `views/attendance/checkin.php` with instant search/Member ID entry.
  3. **Smart Rule:** Display warning badge if member's plan is expired or has overdue balance upon check-in.
  4. Implement `views/attendance/index.php` (Daily attendance list & check-out time logger).
* **Key Files:**
  * `classes/Attendance.php`
  * `controllers/AttendanceController.php`
  * `views/attendance/*.php`
* **Team Allocation:**
  * **Member 5:** Attendance model, quick check-in UI & AJAX search.

---

### 📌 Day 12: Trainer Management Module
* **Goal:** Trainer profiles, specializations, hourly rates, and workload.
* **Tasks:**
  1. Create `classes/Trainer.php`.
  2. Build `views/trainers/index.php`, `views/trainers/create.php`, `views/trainers/edit.php`.
  3. Assign user credentials to trainers for role-based portal access.
  4. Trainer detail page showing assigned classes and active trainee members.
* **Key Files:**
  * `classes/Trainer.php`
  * `controllers/TrainerController.php`
  * `views/trainers/*.php`
* **Team Allocation:**
  * **Member 3:** Trainer management & assigned workload display.

---

### 📌 Day 13: Workout Classes & Conflict Detection Engine
* **Goal:** Class scheduling (Yoga, CrossFit, HIIT) with trainer conflict prevention.
* **Tasks:**
  1. Create `classes/GymClass.php`.
  2. Build `views/classes/index.php` (Weekly class timetable / schedule grid).
  3. **Smart Feature (Conflict Engine):** Validate that a trainer cannot be booked for overlapping class schedules.
  4. Enforce class capacity limits upon member booking.
* **Key Files:**
  * `classes/GymClass.php`
  * `controllers/ClassController.php`
  * `views/classes/*.php`
* **Team Allocation:**
  * **Member 5:** Workout Class scheduling & timetable conflict detector.

---

### 📌 Day 14: Equipment Inventory Management
* **Goal:** Equipment asset registry, warranty tracking, and condition monitoring.
* **Tasks:**
  1. Create `classes/Equipment.php`.
  2. Build `views/equipment/index.php` (Inventory list with condition badges: Operational, Under Repair, Out of Service).
  3. Build `views/equipment/create.php` and `views/equipment/edit.php` (Purchase date, serial no, vendor, warranty expiration).
* **Key Files:**
  * `classes/Equipment.php`
  * `controllers/EquipmentController.php`
  * `views/equipment/*.php`
* **Team Allocation:**
  * **Member 6:** Equipment inventory CRUD & warranty tracker.

---

### 📌 Day 15: Maintenance Scheduling & Service Alerts
* **Goal:** Track maintenance history and proactive upcoming service notifications.
* **Tasks:**
  1. Create `classes/Maintenance.php`.
  2. Build `views/maintenance/index.php` & `views/maintenance/create.php` (Schedule service, record service cost, technician).
  3. **Smart Feature:** Automated banner / alert badge for equipment overdue for maintenance.
* **Key Files:**
  * `classes/Maintenance.php`
  * `controllers/MaintenanceController.php`
  * `views/maintenance/*.php`
* **Team Allocation:**
  * **Member 6:** Maintenance scheduler & overdue alert logic.

---

# 📊 PHASE 5: Executive Dashboard & Reports (Days 16 – 18)

### 📌 Day 16: Executive Dashboard & KPI Metrics
* **Goal:** High-impact real-time analytics dashboard for Admin & Receptionist.
* **Tasks:**
  1. Create `classes/Dashboard.php` with aggregated queries.
  2. Build KPI cards: Total Active Members, Monthly Revenue, Today's Check-ins, Overdue Payments, Maintenance Pending.
  3. Display "Expiring Soon Memberships" table (Next 7 days) with 1-click renewal action.
  4. Display Recent Activity Log timeline.
* **Key Files:**
  * `classes/Dashboard.php`
  * `views/dashboard/index.php`
* **Team Allocation:**
  * **Member 7 & Member 1:** Dashboard aggregator class & responsive widget cards.

---

### 📌 Day 17: Interactive Chart.js Visualizations
* **Goal:** Beautiful visual charts demonstrating business insights.
* **Tasks:**
  1. Implement **Monthly Revenue Trend** (Line / Area Chart - past 6 months).
  2. Implement **Membership Plan Popularity** (Doughnut Chart).
  3. Implement **Peak Gym Hours Analysis** (Bar Chart based on attendance timestamps).
  4. Add AJAX data endpoint for dynamic chart updating without page refresh.
* **Key Files:**
  * `controllers/AnalyticsController.php`
  * `assets/js/dashboard-charts.js`
* **Team Allocation:**
  * **Member 7:** Chart.js integration & responsive design.
  * **Member 4:** SQL aggregation queries for financial/attendance trends.

---

### 📌 Day 18: Business Reports & Printable Exports
* **Goal:** Filterable reporting engine with print and CSV export capabilities.
* **Tasks:**
  1. Create `classes/Report.php`.
  2. Build `views/reports/revenue.php` (Filter by date range, payment method).
  3. Build `views/reports/attendance.php` (Filter by member, month, peak days).
  4. Build `views/reports/memberships.php` (Active vs Expired breakdown).
  5. Add CSS `@media print` print-friendly styling and CSV export button.
* **Key Files:**
  * `classes/Report.php`
  * `controllers/ReportController.php`
  * `views/reports/*.php`
* **Team Allocation:**
  * **Member 4 & Member 5:** Reporting engine, CSV export, and print stylesheets.

---

# 🛡️ PHASE 6: Hardening, Testing & Viva Prep (Days 19 – 21)

### 📌 Day 19: Security Audit & Edge Case Testing
* **Goal:** Eliminate security vulnerabilities and handle error cases gracefully.
* **Tasks:**
  1. SQL Injection audit (Verify 100% of dynamic queries use PDO parameters).
  2. XSS audit (Ensure all user outputs pass through `htmlspecialchars()`).
  3. CSRF audit (Verify all POST forms check `validate_csrf()`).
  4. Test edge cases: negative amounts, duplicate emails, invalid dates, oversized image uploads.
* **Team Allocation:**
  * **All Members (Coordinated by Member 1):** Code review and security checks.

---

### 📌 Day 20: UI/UX Polish & Dummy Data Population
* **Goal:** Make the application look like a production-grade commercial SaaS platform.
* **Tasks:**
  1. Populate comprehensive demo data: 25+ members, 5 trainers, 10 equipment items, 50+ attendance records, 30+ payments.
  2. Ensure zero broken links or missing images.
  3. Add SweetAlert confirmation modals on all delete/cancel actions.
  4. Verify mobile/tablet responsiveness on all pages.
* **Team Allocation:**
  * **Member 7 & Member 2:** UI polish, animations, and demo dataset perfection.

---

### 📌 Day 21: Documentation, User Manual & Viva Presentation Deck
* **Goal:** Final project report, diagrams, and presentation preparation.
* **Tasks:**
  1. Finalize documentation: ER Diagram, Use Case Diagram, Class Diagram, Sequence Diagrams.
  2. Write clear `README.md` and Installation Guide (`database/schema.sql` import instructions).
  3. Create Viva Presentation Slides highlighting **Business Value, Architecture, Smart Logic, and Security**.
  4. Conduct a mock Viva presentation with all 7 members speaking for their respective modules.
* **Team Allocation:**
  * **All 7 Members:** Final documentation, diagram export, and slide preparation.

---

## 🏆 Checklist for High Distinction (A+) Evaluation

- [ ] **Clean OOP Design:** No inline raw queries inside views.
- [ ] **Security:** PDO Prepared Statements, CSRF Tokens, Password Hash, Session Guards.
- [ ] **Smart Features Working:**
  - [ ] Auto BMI Calculation
  - [ ] Automatic Plan Expiry detection
  - [ ] Trainer Schedule Conflict detection
  - [ ] Overdue Equipment Maintenance alert
  - [ ] Peak Gym Hours Chart
- [ ] **Interactive UI:** Smooth SweetAlerts, Chart.js visuals, responsive navigation.
- [ ] **Complete Test Data:** Database contains realistic, rich records for an impressive demo.
