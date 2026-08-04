# FitTrack – Smart Gym Management & Operations Platform
## Comprehensive Project Plan (High-Distinction Version)

> **Module:** CST 226-2 Web Application Development
>
> **Project Type:** Group Project (7 Members)
>
> **Technology Stack:** PHP (OOP), MySQL, HTML5, CSS3, JavaScript, Bootstrap 5

---

# 1. Vision

## Project Name
**FitTrack – Smart Gym Management & Operations Platform**

## Vision Statement

FitTrack is designed not only to digitize gym operations but also to assist gym owners in making better operational decisions through analytics, structured workflows, and centralized management.

Rather than being a simple CRUD application, FitTrack focuses on solving real business problems.

---

# 2. Problem Statement

Many gyms still manage members, payments, trainers and schedules manually using paper records or spreadsheets.

Common problems include:

- Membership renewal tracking
- Payment monitoring
- Trainer scheduling conflicts
- Equipment maintenance
- Attendance tracking
- Poor business visibility
- Manual reporting

FitTrack addresses these challenges using a centralized web platform.

---

# 3. Objectives

## Primary Objectives

- Digitalize gym administration.
- Centralize operational data.
- Improve operational efficiency.
- Reduce manual work.
- Provide business insights through dashboards.
- Demonstrate strong software engineering practices.

---

# 4. Project Scope

## In Scope

- Authentication
- Member Management
- Trainer Management
- Membership Plans
- Membership Management
- Payments
- Attendance
- Workout Classes
- Equipment Management
- Maintenance Scheduling
- Notifications
- Reports & Analytics

## Out of Scope

- Mobile application
- Online payment gateway
- AI/ML features
- Biometric attendance

---

# 5. Stakeholders

- Gym Owner
- Administrator
- Receptionist
- Trainer
- Members

---

# 6. User Roles

## Administrator
Complete access.

## Receptionist
Operational tasks.

## Trainer
View assigned classes and members.

---

# 7. Core Business Problems Solved

- Forgotten membership renewals
- Trainer allocation
- Equipment maintenance tracking
- Attendance monitoring
- Revenue monitoring
- Class capacity management

---

# 8. Functional Modules

## Authentication
- Login
- Logout
- Password Hashing
- Session Management
- Role-Based Authorization

## Dashboard
- KPIs
- Revenue Cards
- Membership Status
- Charts
- Recent Activities

## Member Management
- CRUD
- BMI
- Fitness Goal
- Emergency Contact
- Photo Upload
- Attendance Summary

## Trainer Management
- CRUD
- Specialization
- Working Hours
- Assigned Classes

## Membership Plans
- Plan CRUD
- Pricing
- Duration
- Benefits

## Membership Management
- Assign Plan
- Renew
- Suspend
- Expire
- Cancel

## Attendance
- Daily Check-in
- History
- Statistics
- Peak Hour Analysis

## Workout Classes
- Schedule
- Capacity
- Conflict Detection

## Equipment Management
- Equipment Inventory
- Purchase Details
- Warranty
- Status

## Maintenance
- Maintenance Schedule
- Last Service
- Next Service
- Service History

## Payment Module
- Record Payments
- Payment History
- Outstanding Balance
- Revenue Tracking

## Reports
- Revenue Report
- Attendance Report
- Membership Report
- Equipment Report
- Trainer Workload

---

# 9. Non-Functional Requirements

## Security
- Password Hashing
- Prepared Statements
- Input Validation
- CSRF Protection
- XSS Prevention
- Session Timeout
- Secure File Uploads

## Performance
- Optimized SQL
- Pagination
- Efficient Queries

## Usability
- Responsive UI
- Accessibility
- Consistent Navigation

## Maintainability
- OOP
- Modular Architecture
- Reusable Components

---

# 10. Technology Stack

| Layer | Technology |
|------|------------|
| Frontend | HTML5, CSS3, Bootstrap 5, JavaScript |
| Backend | PHP 8+ (OOP) |
| Database | MySQL |
| Version Control | Git & GitHub |
| Development | XAMPP + VS Code |

---

# 11. Proposed Database

## Tables

1. users
2. roles
3. members
4. trainers
5. membership_plans
6. memberships
7. payments
8. attendance
9. classes
10. equipment
11. maintenance
12. notifications
13. activity_logs
14. settings

---

# 12. OOP Architecture

Classes

- Database
- User
- Auth
- Member
- Trainer
- MembershipPlan
- Membership
- Payment
- Attendance
- GymClass
- Equipment
- Maintenance
- Report

---

# 13. Folder Structure

```text
FitTrack/
├── assets/
├── auth/
├── classes/
├── config/
├── controllers/
├── includes/
├── models/
├── pages/
├── uploads/
├── reports/
├── database/
├── tests/
└── README.md
```

---

# 14. Project Phases

## Phase 1
Requirements Engineering

- Stakeholder Analysis
- Functional Requirements
- Non-functional Requirements
- Business Rules
- Use Cases

## Phase 2
System Analysis

- ER Diagram
- Data Dictionary
- Domain Model
- Risk Analysis

## Phase 3
System Design

- UI Wireframes
- Class Diagram
- Sequence Diagram
- Activity Diagram
- Navigation Structure
- Database Schema

## Phase 4
Development

- Backend
- Frontend
- CRUD
- Validation
- Security

## Phase 5
Testing

- Unit Testing
- Integration Testing
- System Testing
- UAT

## Phase 6
Deployment & Documentation

- User Manual
- Installation Guide
- Final Report
- Presentation

---

# 15. Risk Management

| Risk | Mitigation |
|------|------------|
| Scope Creep | Freeze MVP before adding features |
| Merge Conflicts | Git branching strategy |
| Database Errors | ER review before coding |
| Unequal Workload | Assign module ownership |
| Time Constraints | Weekly milestones |

---

# 16. Git Strategy

- main
- develop
- feature/*
- bugfix/*

Commit frequently with meaningful messages.

---

# 17. Team Allocation

| Member | Responsibility |
|------|----------------|
| 1 | Authentication & Security |
| 2 | Member Module |
| 3 | Trainer & Classes |
| 4 | Memberships & Plans |
| 5 | Payments & Reports |
| 6 | Equipment & Maintenance |
| 7 | UI/UX, Testing, Documentation, GitHub |

---

# 18. Milestones

Week 1: Planning

Week 2: Database + UI

Week 3: Authentication

Week 4: Core CRUD

Week 5: Analytics & Reports

Week 6: Testing

Week 7: Documentation

Week 8: Final Submission

---

# 19. Success Criteria

- Meets all assignment requirements.
- Responsive and intuitive interface.
- Secure implementation.
- Clean OOP architecture.
- Normalized database.
- Comprehensive documentation.
- Stable, well-tested application.

---

# 20. Honest Assessment

This plan intentionally goes beyond the assignment checklist. However, **not every feature should be implemented unless the team has the capacity**. The recommended strategy is to define all modules in the design documentation, identify a Minimum Viable Product (MVP), complete it to a high standard, and then add enhancement modules only if time permits. Quality and completeness are more valuable than an ambitious but unfinished system.
