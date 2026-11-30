# NATIONAL INSTITUTE OF ELECTRONICS AND INFORMATION TECHNOLOGY

Deemed to be University Under District Category  
NIELIT Aizawl Centre, Zuangtui

## BCA MINOR PROJECT

# Biaki Book Store

### A Laravel Book Marketplace for PDF and Physical Books

Project report submitted in partial fulfilment of the requirements for the Bachelor of Computer Applications (BCA) Minor Project.

**Session:** 2024-2027  
**Under the guidance of:** Lalsiamkima, Faculty, NIELIT Aizawl Centre  
**Submitted by:** Lalbiakhlui  
**Roll No.:** 2424BCA002  
**Registration No.:** 2405706

---

# CERTIFICATE OF APPROVAL

The project report entitled **“Biaki Book Store: A Laravel Book Marketplace for PDF and Physical Books”** is submitted for consideration as a BCA Minor Project at NIELIT Aizawl Centre.

This page is reserved for review and approval by the institute.

| Internal Examiner | External Examiner |
|---|---|
| Signature: ____________________ | Signature: ____________________ |
| Name: ________________________ | Name: ________________________ |
| Date: _________________________ | Date: _________________________ |

Place: Aizawl

---

# CERTIFICATE OF COMPLETION

This is a certificate page for completion of the project report entitled **“Biaki Book Store: A Laravel Book Marketplace for PDF and Physical Books”**, submitted by Lalbiakhlui for the BCA Minor Project. The institute may complete this page after its review.

**Project Guide:** Lalsiamkima, Faculty, NIELIT Aizawl Centre

Signature: ____________________  
Date: _________________________  
Place: Aizawl

---

# CERTIFICATE OF DECLARATION

I, Lalbiakhlui, declare that this report describes the Biaki Book Store project developed for the BCA Minor Project at NIELIT Aizawl Centre. This report has not been submitted to another institute for another qualification.

Signature: ____________________  
Date: _________________________  
Place: Aizawl

---

# ACKNOWLEDGMENT

I would like to thank my project guide, Lalsiamkima, Faculty, NIELIT Aizawl Centre, for guidance and advice during this project. I also thank the Director-in-Charge, faculty, and technical staff of NIELIT Aizawl Centre for their support. I am grateful to my family and friends for their encouragement and feedback.

Date: _________________________  
Place: Aizawl

**Lalbiakhlui**  
Bachelor of Computer Applications  
Registration No.: 2405706

---

# ABSTRACT

Biaki Book Store is a web application for listing, buying, and managing books. It supports PDF e-books and physical books. Buyers can browse approved books, place an order, and see their purchases in a Library. A buyer who has paid for a PDF book can open or download its file. Physical book orders include delivery details, stock control, and order status tracking.

The application is built with Laravel 12 and PHP 8.2 or later. It uses Laravel Blade pages, a relational database, and Vite with Tailwind CSS for front-end assets. The system has three roles: Buyer, Seller, and Admin. Sellers submit books for approval and manage their own catalogue and orders. Admin users review books and manage user roles, categories, purchases, and refund status.

Checkout prices are calculated on the server and can include GST. Physical books support prepaid and cash-on-delivery (COD) order records. The prepaid flow is a demonstration only; the project does not connect to a real payment gateway. The codebase includes automated feature tests for purchase, stock, delivery, PDF access, GST, cancellation, and role access. This report does not claim those tests passed in a test run.

The project demonstrates how a role-based book marketplace can be built with Laravel. A real payment service, production deployment, and additional operational checks would be needed before using the application for real sales.

---

# CONTENTS

- Chapter 1: Introduction
- 1.1 Introduction
- 1.2 Objectives
- 1.3 Scope
- 1.4 System Limitations
- 1.5 Goals of the Biaki Book Store
- Chapter 2: System Analysis
- 2.1 Need for the System
- 2.2 Feasibility Study
- 2.3 Hardware Requirements
- 2.4 Software Requirements Specification
- Chapter 3: System Design
- 3.1 Program Structure
- 3.2 Modularization Details
- 3.3 User Interface Design
- 3.4 Database Design
- Chapter 4: Coding and Implementation
- 4.1 Complete Project Coding
- 4.2 Comments and Description of Coding Segments
- 4.3 Standardization of the Coding
- 4.4 Error Handling Mechanism
- 4.5 Parameters Calling and Passing
- 4.6 Validation Checks
- Chapter 5: System Testing
- 5.1 Testing Approach
- 5.2 Testing Techniques and Strategies
- 5.3 Test Case Design
- 5.4 Test Reports and Analytical Outcomes
- Chapter 6: Output
- Chapter 7: Limitations, Conclusion, and Future Scope
- Bibliography

---

# CHAPTER 1: INTRODUCTION

## 1.1 Introduction

People use books for study, work, and enjoyment. A small book seller may need a simple way to display books and manage orders online. Buyers also need a place where they can find available books and check their orders.

Biaki Book Store is a web application that brings these tasks together. It supports PDF e-books and physical books. Buyers can browse a catalogue and use a Library to see their purchases. Sellers can submit books and manage orders for their own books. An administrator can review listings and manage parts of the marketplace.

This report describes the Laravel version of Biaki Book Store.

## 1.2 Objectives

- Build a web catalogue for approved PDF and physical books.
- Let buyers register, sign in, buy books, and view their orders.
- Let sellers submit and manage their own books.
- Give administrators tools to approve books and manage users, categories, and purchases.
- Record stock, price, GST, payment method, delivery, and cancellation information.
- Protect buyer files and role-specific pages from unauthorized access.

## 1.3 Scope

The application includes:

- Buyer and seller registration and login.
- Public browsing and searching of approved books.
- Book formats for PDF and physical copies.
- Seller book submission, editing, and catalogue management.
- Admin approval and rejection of books.
- Purchase and Library pages for buyers.
- PDF open and download actions for eligible paid purchases.
- Physical book checkout with quantity, delivery address, stock, and tracking information.
- Prepaid demonstration and COD order records for physical books.
- Seller delivery and payment status management.
- Buyer cancellation requests and seller review.
- GST and shipping price information.

## 1.4 System Limitations

- The prepaid checkout is a demo. No real payment provider receives or verifies money.
- A refund action records a refunded status in the application; it does not return money through a payment service.
- The project does not connect tracking numbers to a courier service.
- A production deployment still needs configuration, operational security, backups, and monitoring.

## 1.5 Goals of the Biaki Book Store

The main goal is to provide a clear online flow for book discovery and order management. Buyers can see their own orders, sellers can manage their catalogue and fulfillment, and administrators can review listings and manage marketplace records. The design also keeps PDF files in private storage and calculates purchase totals on the server.

---

# CHAPTER 2: SYSTEM ANALYSIS

## 2.1 Need for the System

Managing a catalogue and orders through messages or paper records can make it hard to keep book details, stock, and order status up to date. A web application can provide one place for the catalogue and separate pages for buyers, sellers, and administrators.

This project addresses those needs with role-based access. Buyers see books and their own Library. Sellers see their own books, orders, and payment information. Administrators review listings and manage users and categories.

## 2.2 Feasibility Study

### Technical Feasibility

The project uses Laravel, PHP, a relational database, and common web technologies. These tools can run on a local development computer or a compatible web server. Composer and npm manage the application dependencies and front-end build.

### Operational Feasibility

The application has distinct Buyer, Seller, and Admin workflows. A seller submits a book, an administrator reviews it, and a buyer can purchase it after approval. This gives each user a clear set of actions.

### Economic Feasibility

The project uses open-source development tools. A local demonstration can be run without a paid payment service. A real deployment may have hosting, domain, email, payment provider, and maintenance costs.

## 2.3 Hardware Requirements

The project does not require specialized hardware for local development. A typical computer with enough memory and disk space to run PHP, a database server, Composer, and Node.js is suitable. A server used for public access should be sized for its expected traffic and file storage.

## 2.4 Software Requirements Specification

### Software Requirements

- PHP 8.2 or later.
- Laravel 12 and Composer.
- A Laravel-supported database. The project setup instructions use MySQL.
- Node.js and npm for Vite and front-end assets.
- A modern web browser.

### Functional Requirements

- Users can register as a buyer or seller and sign in.
- Buyers can view approved books, search, and filter by format.
- Sellers can create and edit books and view their own orders.
- Admin users can approve or reject books and manage categories and users.
- Buyers can create purchase records and view their Library.
- Buyers can access a PDF only when they own a paid purchase.
- Physical orders check stock and store delivery details.
- Sellers can update delivery status and eligible payment records.
- Buyers can request cancellation for eligible physical orders.

### Non-Functional Requirements

- Role and ownership checks limit access to private actions and records.
- Server-side validation protects data entry.
- Purchase totals are calculated on the server.
- Private PDF files are served only through an authorized route.
- The interface should be usable in a modern browser.

---

# CHAPTER 3: SYSTEM DESIGN

## 3.1 Program Structure

The Laravel application is divided into routes, controllers, models, middleware, views, and database migrations.

- `routes/web.php` defines public routes and protected Buyer, Seller, and Admin routes.
- `app/Http/Controllers` contains actions for authentication, books, purchases, sellers, administrators, and cancellations.
- `app/Models` contains the User, Book, Category, and Purchase models.
- `app/Http/Middleware/EnsureRole.php` checks role access for protected route groups.
- `resources/views` contains Blade templates for the storefront and user portals.
- `database/migrations` defines the application tables and schema changes.
- `database/seeders` provides category and demo data setup.

## 3.2 Modularization Details

### Authentication Module

Users can register as buyers or sellers, sign in, and sign out. Login and registration requests are limited to reduce repeated attempts. The admin role is assigned separately by an administrator or during local setup.

### Buyer Module

Buyers browse books, place orders, search and filter their Library, review physical order status, and request cancellation where allowed. PDF open and download actions check purchase ownership and paid status.

### Seller Module

Sellers create and edit their own book listings, upload covers and PDF files, view their catalogue, and manage orders for their books. A newly submitted or edited book requires admin approval before it appears in the public catalogue.

### Admin Module

Administrators review book submissions, manage user roles and active status, manage categories, view purchases, and update purchase refund status.

## 3.3 User Interface Design

The interface uses Blade templates and separate layouts for the storefront and role-specific portals. The views include the book catalogue, book details, checkout, buyer Library, seller catalogue and orders, and admin pages. Front-end assets are built with Vite and Tailwind CSS.

## 3.4 Database Design

The main application data is stored in four tables. Laravel also creates supporting tables for users, cache, and background jobs.

| Table | Purpose | Example fields |
|---|---|---|
| `users` | Buyer, seller, and admin accounts | Name, email, password, role, active status |
| `categories` | Book categories | Name |
| `books` | Seller book listings | Seller, category, title, author, price, format, stock, status, cover path, PDF path |
| `purchases` | Buyer order records | Buyer, book, quantity, totals, payment method, status, shipping, tracking, cancellation fields |

### Relationships

- A seller can have many books.
- A category can contain many books.
- A buyer can have many purchases.
- A book can be included in many purchases.
- Each purchase belongs to one buyer and one book.
- A purchase can record the admin user who reviewed a cancellation request.

### Important Data Rules

Book listings include a status such as pending, approved, or rejected. Purchases store price details such as subtotal, GST rate, GST amount, shipping fee, and final amount. Physical purchases also store delivery and tracking details. The application uses database transactions when reserving stock and creating physical orders.

---

# CHAPTER 4: CODING AND IMPLEMENTATION

## 4.1 Complete Project Coding

The application code is organized using Laravel's MVC structure. Routes receive web requests, controllers apply rules and coordinate the work, models read and write database records, and Blade templates render pages. The main application code is in `app/`, `routes/`, `resources/views/`, and `database/`. The full source code is supplied in the project folder; it is not copied into this report because the source files are easier to review in the application itself.

## 4.2 Comments and Description of Coding Segments

The code is divided into functional areas. `AuthController` handles registration and login. `BookController` lists and displays approved books. `PurchaseController` handles checkout, Library views, and authorized PDF access. `SellerBookController` manages seller books, orders, delivery, and payments. `AdminController` manages book approvals, users, categories, and purchases. `CancellationController` processes buyer requests and seller decisions.

The route file `routes/web.php` connects URLs to controller actions. Buyer, seller, and admin routes require login and the correct role. Actions that change data use protected HTTP methods and Laravel validation.

## 4.3 Standardization of the Coding

The application follows Laravel's common folder structure and naming style. Classes use PHP namespaces and Composer's PSR-4 autoloading. Route names, model names, controller names, and Blade templates identify their features. Database changes are recorded as migrations so the schema can be created in order. Formatting and validation rules are kept close to the code that uses them.

## 4.4 Error Handling Mechanism

Laravel validation returns field errors to the form. Controllers use HTTP error responses such as 403 for blocked access, 404 for unavailable or private records, and 422 for invalid state changes. Some actions return JSON when the request expects it; browser form submissions receive redirects and status messages. Database transactions protect stock and order changes that must be saved together.

## 4.5 Parameters Calling and Passing

Route parameters identify books and purchases, and Laravel resolves model parameters for controller methods. Form values arrive through the request object and are validated before use. Search and filter values are limited to expected formats. Models use Eloquent relationships to connect buyers, sellers, books, categories, and purchases. Controllers pass the resulting data to Blade views or return JSON for interactive actions.

## 4.6 Validation Checks

Book forms validate required titles, prices, formats, category IDs, image uploads, PDF files, GST data, stock, and shipping fees. Checkout validates payment method, quantity, buyer contact details, and shipping address for physical books. The server recalculates the total and rejects a stale quoted total. Purchase and cancellation actions also check ownership, payment state, stock, book status, and delivery state.

### Important Application Routes

- `/` and `/books/{book}` show the catalogue and book details.
- `/login` and `/register` provide account access.
- `/library` shows a buyer's purchases.
- `/library/{purchase}/open` and `/download` serve an eligible purchased PDF.
- `/seller/catalogue`, `/seller/orders`, and `/seller/payments` are seller areas.
- `/admin` and its sub-pages provide administrator functions.

### Book Submission and Approval

A seller submits the title, author, category, description, price, format, and relevant file or stock details. Cover images are validated and stored on the public disk. PDF files are stored on the private local disk. The book starts as pending. An administrator can approve or reject it. Only approved books are available in the public catalogue and checkout.

### Checkout and Price Calculation

The application calculates price totals on the server using the book's price, quantity, GST rate, and applicable shipping fee. The checkout request can include a quoted total so the server can reject a stale price. For physical books, the system checks stock inside a database transaction, decreases stock, and creates a purchase record.

PDF purchases use a demo prepaid flow and are recorded as paid by the application. Physical books can use demo prepaid or COD. A COD order remains unpaid until delivery and seller confirmation. These records do not prove that an external payment was received.

### Order and Cancellation Handling

Sellers update physical delivery progress. Buyers can view tracking numbers and delivery status in the Library. A buyer may submit a cancellation request for an eligible physical order before delivery. The seller reviews the request. The application blocks some payment and delivery changes while the request is pending. Stock is restored when an unshipped cancellation is approved.

### Validation and Access Checks

The application validates user input on the server. It checks role access and resource ownership before protected actions. PDF access checks that the signed-in buyer owns the purchase, that the purchase is paid, that the book is a PDF, and that the stored file exists. Laravel's web middleware also provides CSRF protection for form requests.

---

# CHAPTER 5: SYSTEM TESTING

## 5.1 Testing Approach

The project contains automated feature tests. They use Laravel's test framework to send requests and check responses and database changes. This report was prepared by inspecting the source code and test files. It does not state that the tests were run for this report, and it does not claim a pass rate.

## 5.2 Testing Techniques and Strategies

The existing feature tests use Laravel's request and database testing tools. `phpunit.xml` sets the test database to SQLite in memory, and the feature tests refresh the database between tests. This keeps test records separate from normal application data. The tests cover the following areas:

| Test area | Expected behavior checked in the project tests |
|---|---|
| Purchase and payment | Valid purchase flow, payment method restrictions, and payment status rules |
| Quantity and stock | Quantity validation, stock limits, and stock restoration on cancellation |
| PDF access | Only the paid owner can open or download a PDF purchase |
| Price and GST | Server-side totals, GST rounding, shipping rules, and stale quote rejection |
| Cancellation | Buyer request rules, seller review, ownership checks, and delivery restrictions |
| Seller access | Sellers can see and update only their own books and orders |
| Library | Buyer order filters, search, counts, and private order details |

## 5.3 Test Case Design

| ID | Test | Expected result |
|---|---|---|
| TC01 | Register a buyer with valid details | Account is created and the user can sign in |
| TC02 | Open a seller-only page as a buyer | Access is denied |
| TC03 | View a pending book as a public visitor | The book is not available in the public catalogue |
| TC04 | Buy an approved PDF using the demo flow | A purchase is recorded and PDF actions appear in the buyer's Library |
| TC05 | Open another buyer's PDF purchase URL | Access is denied |
| TC06 | Order a physical quantity greater than available stock | The order is rejected and stock is not reduced |
| TC07 | Place a physical COD order | Order is recorded as pending with delivery details |
| TC08 | Request cancellation for an eligible physical order | Request is recorded and shown for seller review |
| TC09 | Seller views another seller's order | Access is denied |
| TC10 | Submit a stale checkout total | The server rejects it and asks the buyer to review the current price |

These test cases are based on expected application behavior. They can be run from the project test suite. Results are not marked as passed in this report because no test run is being reported here.

## 5.4 Test Reports and Analytical Outcomes

The project contains feature tests for payment and order status, PDF access, GST totals, stock and quantity, cancellation requests, seller ownership, buyer Library filters, and order views. The expected outcome is that valid actions are accepted, invalid or unauthorized actions are rejected, and database records remain consistent. Test execution results should be entered here after running the suite in the final environment. This report does not invent a pass count or test environment result.

---

# CHAPTER 6: OUTPUT

This chapter describes the main output pages and workflows of Biaki Book Store.

## 6.1 Public Catalogue

The public catalogue displays approved books with search and format filters. A visitor can open a book detail page. Buying actions are available to signed-in buyers.

## 6.2 Buyer Pages

The buyer pages include registration, login, book details, checkout, payment success for prepaid orders, and the Library. The Library can filter and search purchases. Paid PDF purchases provide reading and download actions. Physical purchases show order and delivery information.

## 6.3 Seller Pages

Seller pages include the dashboard, book catalogue, book submission and editing forms, order list, order details, and payment information. The seller can see review status for book submissions and update eligible physical order progress.

## 6.4 Administrator Pages

Admin pages include a dashboard, book approval list, user list, category manager, and purchase list. Admin actions are restricted to users with the admin role.

## 6.5 Main Workflow Summary

1. A buyer or seller creates an account and signs in.
2. A seller adds a book and waits for admin review.
3. An administrator approves the book.
4. A buyer selects the approved book and completes the available checkout flow.
5. The buyer views the purchase in the Library.
6. For physical books, the seller updates order and delivery progress.
7. If cancellation is requested, the seller reviews it before the order can proceed.

---

# CHAPTER 7: LIMITATIONS, CONCLUSION, AND FUTURE SCOPE

## 7.1 Drawbacks and Limitations

### Demo Payment

The prepaid flow is for demonstration. It does not connect to a payment gateway or independently verify payment. A purchase marked paid by the demo should not be treated as a real transaction.

### Refund Record Only

Admin and seller actions can update purchase status. The project does not issue an actual refund through a payment provider.

### Courier Integration

The project stores a tracking number and delivery status. It does not query a courier service for live location updates.

### Production Readiness

Before public use, the application needs production environment configuration, secure deployment, backups, logging and monitoring, and operational review. Account suspension is checked at login; the current role middleware does not check active status on every request.

### Email and Account Recovery

The project does not provide a complete email verification or password reset workflow.

## 7.2 Conclusion

Biaki Book Store is a Laravel web application for managing PDF and physical book listings and orders. Buyers can browse approved books and view their purchases. Sellers can manage their books and orders. Administrators can review listings and manage users, categories, and purchase records.

The application demonstrates role-based access, book approval, server-side price calculation, stock control, PDF ownership checks, delivery tracking, and cancellation review. Its prepaid payment flow is only a demo, so the project is a learning prototype rather than a complete production payment system.

## 7.3 Future Scope of Enhancement

- Connect a real payment provider and verify payment callbacks.
- Connect refunds to the payment provider.
- Add email notifications for account and order updates.
- Add password reset and email verification.
- Add courier service integration for live tracking.
- Check account active status on every authenticated request.
- Add more reports and exports for sellers and administrators.
- Add deployment documentation, backups, monitoring, and operational security settings.

---

# BIBLIOGRAPHY

- Laravel. *Laravel 12 Documentation*. https://laravel.com/docs/12.x
- PHP Documentation Group. *PHP Manual*. https://www.php.net/manual/en/
- Composer. *Composer Documentation*. https://getcomposer.org/doc/
- Tailwind Labs. *Tailwind CSS Documentation*. https://tailwindcss.com/docs
- Vite. *Vite Documentation*. https://vite.dev/guide/
