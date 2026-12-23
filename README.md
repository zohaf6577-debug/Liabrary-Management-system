# Library Management System (LMS)
### The University of Chakwal — Department of Computer Science & Information Technology
**Standard**: IEEE 830 SRS Specification  
**Project Group**: Group 3 — Software Engineering  
**Version**: 1.1

---

## 📖 Overview

The **Library Management System (LMS)** is a full-stack web application designed for academic libraries to replace paper-based methods with streamlined digital workflows. It implements full **Role-Based Access Control (RBAC)** across three primary user roles:
1. **System Administrator**: User lifecycle management, role assignments, system-wide settings, and auditing reports.
2. **Librarian (Staff)**: Catalog management (CRUD), student registration, circulation desk (Issue/Return with automatic fine calculation), reservation queue fulfillment, and fine collection.
3. **Library Member (Student)**: Book search with real-time shelf availability, hold reservations for unavailable titles, active loan tracking, personal borrowing history, and fine statements.

---

## 🛠️ Tech Stack & Architecture

- **Frontend**: Responsive HTML5, CSS3, Vanilla JavaScript, Bootstrap 5.3.3, and Bootstrap Icons 1.11.3.
- **Backend**: Native PHP 8 (PDO with prepared statements, strict input validation, XSS escaping, CSRF protection, no third-party framework dependencies).
- **Database**: MySQL on XAMPP (`library_db`), manageable via phpMyAdmin.
- **Design Theme**: Academic and calm — Primary Deep Blue (`#1E3A8A`), Accent Teal (`#0D9488`), Canvas Slate (`#F8FAFC`), and clean card typography.
- **Architecture**: 3-Tier Layered Architecture (Presentation Layer &rarr; PHP Application Logic &rarr; MySQL Database).

---

## 🚀 Quick Setup Guide for XAMPP

### Step 1: Place the Project in XAMPP
Ensure the project folder is placed directly inside your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\Liabrary-Management-system\
```

### Step 2: Start Apache and MySQL Services
1. Open the **XAMPP Control Panel**.
2. Click **Start** for the **Apache** module.
3. Click **Start** for the **MySQL** module.
*(Verify both modules turn green and show active port numbers, e.g., 80/443 for Apache and 3306 for MySQL).*

### Step 3: Create and Import the Database
1. Open your web browser and navigate to **phpMyAdmin**:
   ```
   http://localhost/phpmyadmin/
   ```
2. Click **New** in the left sidebar to create a database:
   - Database name: `library_db`
   - Collation: `utf8mb4_unicode_ci` (or `utf8mb4_general_ci`)
   - Click **Create**.
3. With `library_db` selected, click on the **Import** tab at the top.
4. Click **Choose File** and select the provided `database.sql` file located in the project root:
   ```
   C:\xampp\htdocs\Liabrary-Management-system\database.sql
   ```
5. Scroll down and click **Import** (or **Go**).
*(All 7 tables and seed records for users, members, books, active loans, fines, and reservations will be created automatically).*

### Step 4: Access the Application
Open your browser and navigate to:
```
http://localhost/Liabrary-Management-system/
```

---

## 🔑 Default Login Credentials

All seed accounts are pre-configured in `database.sql` with securely hashed passwords (`password_hash` with BCRYPT). You can log in using either the **Username** or the **Institutional Email**:

| Role | Username | Institutional Email | Password | Description |
| :--- | :--- | :--- | :--- | :--- |
| **System Administrator** | `admin` | `admin@uoc.edu.pk` | `admin123` | Full access to users, settings, and executive audits |
| **Librarian (Staff)** | `librarian1` | `librarian1@uoc.edu.pk` | `lib123` | Circulation desk, book & member CRUD, fines & reservations |
| **Librarian (Staff)** | `librarian2` | `librarian2@uoc.edu.pk` | `lib123` | Secondary staff operator account |
| **Member (Student)** | `malaika` | `malaika.nisar@uoc.edu.pk` | `student123` | Student ID: `UOC-ITEF2025-065` (Has 1 active loan) |
| **Member (Student)** | `zoha` | `zoha.fatima@uoc.edu.pk` | `student123` | Student ID: `UOC-ITEF2025-081` (Has 1 overdue loan & fine) |
| **Member (Student)** | `alisha` | `alisha.fatima@uoc.edu.pk` | `student123` | Student ID: `UOC-ITEF2025-059` (Has 1 active loan) |
| **Member (Student)** | `alishba` | `alishba.abid@uoc.edu.pk` | `student123` | Student ID: `UOC-ITEF2025-067` (Has 1 pending reservation) |
| **Member (Student)** | `isra` | `isra.aslam@uoc.edu.pk` | `student123` | Student ID: `UOC-ITEF2025-083` (Has 1 reserved book on hold) |

> 💡 **Tip**: The login page includes convenient **1-click auto-fill buttons** for quick testing of any role!

---

## 📋 Functional Requirements Coverage

| Req ID | Title | Implementation |
| :--- | :--- | :--- |
| **FR-01** | User Authentication | Username or email login, bcrypt password hashing & verification in `index.php`. |
| **FR-02** | Role-Based Access | Server-side session verification (`includes/auth.php`) enforcing permissions per route. |
| **FR-03** | Book Management | Full CRUD in `librarian/books.php` (Title, Author, Category, ISBN, Copies, Status). |
| **FR-04** | Member Management | Student registration & profile management in `librarian/members.php`. |
| **FR-05** | Search Books | Dynamic search across Title, Author, Category, ISBN, or Book ID in `member/search.php`. |
| **FR-06** | Book Availability | Color-coded badges: `Available` (Green), `Issued` (Orange), `Reserved` (Blue). |
| **FR-07** | Issue Book | Circulation checkout (`librarian/issue.php`) recording issue date, due date & transaction ID. |
| **FR-08** | Return Book | Check-in desk (`librarian/return.php`) recording return date and checking loan timeliness. |
| **FR-09** | Automatic Fine | Computes overdue penalties automatically: $\text{Fine} = \text{Overdue Days} \times \text{Rate}$. |
| **FR-10** | Fine Management | Fines ledger (`librarian/fines.php`) with 1-click status settlement (`Unpaid` &rarr; `Paid`). |
| **FR-11** | Book Reservation | Members can reserve unavailable books in `member/search.php`; blocks Available books and duplicate holds. |
| **FR-12** | Reservation Management | Queue management in `librarian/reservations.php` (`Pending`, `Available`, `Completed`, `Cancelled`). |
| **FR-13** | Borrowing History | Lifetime loans timeline in `member/history.php` with filterable active/returned views. |
| **FR-14** | Member Fine History | Fine breakdown in `member/fines.php` displaying overdue days, amounts, and receipts. |
| **FR-15** | Secure Logout | Session regeneration, cookie invalidation, and flash confirmation in `logout.php`. |
| **FR-16** | System Reports | Comprehensive audit reports in `librarian/reports.php` and `admin/reports.php` with print support. |

---

## 🔄 Core Use Case Workflows

### UC-01: Issue Book
1. Librarian logs into the portal and navigates to **Issue Book**.
2. Enters or selects a Member ID / Student ID (e.g., `UOC-ITEF2025-065`).
3. Enters or selects an Available Book ID (e.g., `1`).
4. System verifies that the member is registered and active, and that the book status is `Available`.
5. Confirms issue; system records issue date, due date (default: today + 14 days), updates book status to `Issued`, and displays transaction confirmation.

### UC-02: Return Book
1. Librarian navigates to **Return Book**.
2. Enters Book ID or Issue Transaction ID (e.g., Book ID `3` or Issue ID `2`).
3. System fetches the active loan, displaying borrower name, issue date, and due date.
4. If returned past the due date, system automatically calculates the fine ($days \times 10\text{ PKR}$) and records an `Unpaid` fine.
5. If another student has a `Pending` reservation for this book, the system marks the reservation `Available` (Ready for Pickup) and sets the book status to `Reserved`. Otherwise, the book status resets to `Available`.

### UC-03: Reserve Book
1. Student logs into the portal and clicks **Search Catalog**.
2. Searches by title or category.
3. If the book is `Available`, clicking it displays a notification: *"Reservation is unnecessary under current policy as the book is currently available on shelf."*
4. If the book is `Issued` or `Reserved`, student clicks **Reserve Book**.
5. System verifies student does not already have an active hold on this book, saves the reservation in `Pending` status, and shows confirmation.

---

## 🔒 Security Features

- **Prepared Statements**: All database operations use PHP PDO with parameterized queries to completely eliminate SQL injection.
- **Cross-Site Request Forgery (CSRF)**: Every state-changing form incorporates a cryptographically secure token validated via `hash_equals()`.
- **Cross-Site Scripting (XSS)**: All user inputs and database outputs are escaped using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Session Protection**: `session.cookie_httponly = 1`, `session.use_only_cookies = 1`, and `session_regenerate_id()` on login to prevent fixation.
- **Server-Side Authorization**: Every administrative and staff route enforces strict role checks using `require_role(...)`.

---

## 📂 Project Directory Structure

```
Liabrary-Management-system/
├── config/
│   └── db.php                  # PDO connection handler and database error guidance
├── includes/
│   ├── auth.php                # Authentication guards and role verification
│   ├── csrf.php                # CSRF token generator and validator
│   ├── functions.php           # Helper utilities (fines, date formatting, badges)
│   ├── header.php              # Responsive topbar and dynamic sidebar navigation
│   └── footer.php              # Modern footer and JavaScript asset loader
├── admin/
│   ├── dashboard.php           # System KPIs and quick circulation settings
│   ├── users.php               # User CRUD, role assignments, password reset
│   ├── settings.php            # Loan period, fine per day, university metadata
│   └── reports.php             # Executive audit reports and top borrower stats
├── librarian/
│   ├── dashboard.php           # Circulation metrics and urgent overdue watchlist
│   ├── books.php               # Book inventory CRUD and category search
│   ├── members.php             # Student registration and account manager
│   ├── issue.php               # UC-01 Issue book circulation desk
│   ├── return.php              # UC-02 Return book desk with fine calculation
│   ├── fines.php               # FR-10 Fines ledger and fee payment collector
│   ├── reservations.php        # FR-12 Reservation queue management
│   └── reports.php             # Circulation and inventory printable reports
├── member/
│   ├── dashboard.php           # Student overview: active loans, holds, dues
│   ├── search.php              # FR-05 Search catalog and UC-03 book reservation
│   ├── reservations.php        # Manage hold requests and pickup notices
│   ├── history.php             # Complete borrowing history and timeline
│   └── fines.php               # Personal fine statement and fee status
├── assets/
│   ├── css/
│   │   └── style.css           # Academic calm UI theme (#1E3A8A, #0D9488, #F8FAFC)
│   ├── js/
│   │   └── main.js             # Table quick-filtering, validation, modals & toasts
│   └── img/
│       └── uoc-logo.svg        # University of Chakwal official insignia crest
├── index.php                   # Unified login portal with demo credentials
├── logout.php                  # Secure session termination
├── database.sql                # Complete schema DDL and realistic seed dataset
└── README.md                   # System documentation and setup guide
```

---

## 👥 Authors & Academic Credits

- **Course**: Software Engineering
- **Institution**: The University of Chakwal — Department of Computer Science & Information Technology
- **Project Group**: Group 3 — Library Management System
- **Authors**:
  1. Malaika Nisar (UOC-ITEF2025-065)
  2. Zoha Fatima (UOC-ITEF2025-081)
  3. Alisha Fatima (UOC-ITEF2025-059)
  4. Alishba Abid (UOC-ITEF2025-067)
  5. Isra Aslam (UOC-ITEF2025-083)
  6. Aleesha Areej (UOC-ITEF2025-080)
- **Course Instructor**: Sir M. Bilal Umer
