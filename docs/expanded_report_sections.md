<!-- INSERT BEFORE: # CHAPTER 2: SYSTEM ANALYSIS -->

## 1.6 Stakeholders and User Roles

The project serves three account roles and one public visitor group. A role describes what an account may do; ownership checks further limit which records a signed-in person may change.

| Stakeholder | Main need | Main system actions |
|---|---|---|
| Public visitor | Find available books before creating an account | Browse approved books, search, filter by format, view details |
| Buyer | Buy and keep track of books | Checkout, view Library, open eligible PDFs, track physical orders, request cancellation |
| Seller | List books and fulfill orders | Create and edit own listings, review own orders, update delivery and eligible COD payment state |
| Administrator | Keep marketplace records organized | Review books, manage users and categories, inspect purchases, record refund status |
| Project maintainer | Install, configure, and maintain the application | Set environment, migrate database, build assets, monitor logs, back up data |

The Buyer and Seller roles are selected during public registration. Administrator access is assigned through controlled account setup or account management. The route middleware checks a user's role before entering role-specific pages. Controller actions also check record ownership where an operation concerns one seller's book, one buyer's purchase, or one seller's order. The application uses both checks because a valid role alone does not prove that a user owns the requested record.

## 1.7 Assumptions, Constraints, and Exclusions

The project assumes that a seller enters accurate book descriptions, prices, tax information, and available stock. A buyer supplies a reachable phone number and a delivery address for a physical order. An administrator reviews new listings before buyers can purchase them. These are business assumptions; the application can validate that fields are present and within allowed limits, but cannot independently verify every fact entered by a person.

The application is a single bookstore marketplace. It does not contain a multi-tenant organization model, an external courier account, a live payment gateway, inventory purchasing from suppliers, a shopping cart with several different books, or a tax filing service. A purchase row represents one book, so a customer buying several titles creates separate purchase records. The prepaid screens are a demonstration payment flow, and an application status of `paid` is not evidence that a bank or payment provider received money.

Laravel, PHP, database, filesystem, and browser versions must be compatible with the installed dependencies. Private PDF access depends on the application server being able to read the local storage disk. Public book covers use the public storage disk. A production deployment must preserve private storage permissions and must not expose the private PDF directory through a public web path.

<!-- INSERT BEFORE: # CHAPTER 3: SYSTEM DESIGN -->

## 2.5 Existing and Proposed System

In a manual small-shop process, a seller may answer availability questions by phone or message, write orders in a notebook, and update stock separately. A buyer has no shared page that shows approved books, purchase details, and delivery progress. When a listing changes, the seller must repeat the information in each conversation. A mistaken stock count can lead to an order that cannot be fulfilled.

The proposed application provides a shared catalogue and saved order records. Public pages show approved listings. Seller records have an owner and review state. Orders preserve buyer, book, quantity, price, payment, delivery, and cancellation details. Buyers see their own Library, while sellers see orders connected to their own books. An administrator reviews the published catalogue and manages user and category data.

| Area | Manual approach | Proposed application |
|---|---|---|
| Book discovery | Ask the shop or search separate social posts | Browse and search one catalogue |
| Listing quality | No formal review step | Admin approval before publication |
| Stock | Updated by hand after an order | Checked and reserved in the checkout transaction |
| Order record | Messages or paper notes | Purchase record linked to buyer and book |
| Order status | Buyer asks the seller for an update | Library shows delivery status and tracking reference |
| PDF access | File may be sent directly and forwarded | Private file route checks buyer, paid status, and format |
| Cancellation | Resolved through messages | Request, seller decision, reason, response, and review time are recorded |

The application does not remove the seller from the process. It gives the seller a consistent record and a controlled interface for actions that still require human judgment, such as accepting a listing or resolving a cancellation after shipment.

## 2.6 Detailed Feasibility Study

### Technical Feasibility

The code uses Laravel 12, PHP 8.2 or later, Blade templates, Eloquent models, migrations, and Vite-managed front-end assets. These components use common development tools and documented interfaces. A local developer can install PHP packages with Composer and front-end packages with npm. The schema can be created by Laravel migrations on a compatible database. Automated feature tests configure an in-memory SQLite database, while local application configuration can use MySQL or another supported driver.

Technical feasibility also depends on storage configuration. Cover images are saved on the public disk and can be served through the public storage link. Book PDFs are saved on the private local disk and are returned through a controller after purchase authorization. File size and MIME rules limit uploads, but deployment still needs storage capacity, backups, and access permissions appropriate for the chosen host.

### Economic Feasibility

PHP, Laravel, Composer, Vite, and Tailwind CSS are open-source tools. Development and a classroom demonstration do not require a commercial license. A public deployment may incur domain, hosting, email, backup storage, monitoring, and payment-provider fees. The current demonstration payment flow avoids processing a real payment, so it cannot be used to collect revenue.

### Operational Feasibility

The three role areas match familiar bookstore responsibilities. Buyers browse, purchase, and track. Sellers maintain listings and fulfillment. Administrators review catalogue entries and user records. The workflow keeps approval and order fulfillment understandable without requiring a separate staff-only desktop program. The application still requires users to follow accurate data-entry practices and an administrator to manage account roles carefully.

### Schedule and Maintenance Feasibility

The application is divided into route, controller, model, view, migration, and seeder areas. This structure allows a developer to update a feature without rewriting the whole application. Migrations record how schema fields were added over time. A future maintainer should preserve existing migration history, add a new migration for schema changes, and back up data before deployment changes.

## 2.7 Functional Requirements and Acceptance Conditions

Functional requirements describe actions the system provides. The acceptance conditions below state an observable result that can be reviewed in the browser or the feature tests. They describe expected behavior and do not claim a test run for this report.

| ID | Requirement | Acceptance condition |
|---|---|---|
| FR-01 | Register as buyer or seller | Valid details create an account with the selected allowed role |
| FR-02 | Sign in and sign out | Valid credentials create an authenticated session; sign out ends it |
| FR-03 | Browse catalogue | Only approved books appear in the public book list |
| FR-04 | Search and filter | Search and format filters narrow the catalogue results |
| FR-05 | Submit a listing | Seller can save a valid PDF or physical listing; it enters pending review |
| FR-06 | Review a listing | Admin can approve or reject a pending listing |
| FR-07 | Place a PDF purchase | Buyer can use prepaid demo flow; a paid purchase is shown in Library |
| FR-08 | Place a physical order | Buyer supplies contact and delivery details; stock is checked and reserved |
| FR-09 | Track a physical order | Buyer sees delivery state and tracking reference in Library |
| FR-10 | Read a purchased PDF | Only the owner of a paid PDF purchase can open or download the private file |
| FR-11 | Manage seller orders | Seller can view and update orders only for books owned by that seller |
| FR-12 | Request cancellation | Eligible buyer can submit a reason for a physical order before delivery |
| FR-13 | Review cancellation | Seller can approve or reject an eligible request; the decision is recorded |
| FR-14 | Manage marketplace | Admin can manage book review, users, categories, purchases, and refund status |
| FR-15 | Calculate order totals | Server calculates amount from current book data, quantity, GST, and shipping rule |

The system distinguishes between a user-interface action and an authoritative server decision. A price displayed in the browser helps the buyer understand the total, but the server calculates the total again before saving a purchase. A seller page may show an order action, but the controller checks seller ownership and purchase state before accepting it.

## 2.8 Non-Functional Requirements

### Security and Privacy

Authenticated routes require a signed-in user. Role middleware restricts Buyer, Seller, and Admin areas. Controllers also check ownership for books, purchases, and seller orders. Laravel's web middleware protects state-changing forms against cross-site request forgery. Login and registration requests are throttled. Passwords are stored through Laravel's hashing cast. Private PDFs are not served as public files; the controller checks that the current user owns a paid purchase and that the book is a PDF before reading from private storage.

### Data Integrity

Database foreign keys connect books to sellers and categories, and purchases to buyers, books, and cancellation reviewers. Checkout uses a database transaction and locks the physical book row before checking and decreasing stock. This prevents two overlapping checkouts from both relying on the same old stock value. The purchase and stock change are saved as one operation.

### Usability

The application groups tasks by role and uses browser-rendered pages. Search, category/format filters, dialogs, status labels, and Library filters reduce the need to remember order identifiers. Some actions return JSON fragments so the page can update a purchase row or dialog without a full-page redirect. The application remains usable through regular HTTP form submissions where those interactions are not used.

### Maintainability and Portability

Laravel conventions organize routes, controllers, models, views, migrations, and seeders. Composer describes PHP dependencies and PSR-4 namespaces. npm scripts build the front-end assets. Database-specific behavior should be reviewed when moving between database engines, especially foreign keys, transaction locking, and schema changes.

### Performance and Availability

The repository does not define a measured service-level target, load-test result, or production availability figure. Catalogue pagination and operational monitoring should be evaluated before a high-traffic deployment. Availability also depends on the database, storage disk, web server, and configuration outside the application code.

## 2.9 Development Process and Project Increments

The application can be understood as a sequence of deliverable increments. The database and authentication foundations support the catalogue; the catalogue supports seller listings and administrator review; purchase records extend the catalogue into checkout; physical-book support adds stock and delivery; cancellation adds a review lifecycle; and the user interface evolves around these services.

| Increment | Main outcome | Main code areas |
|---|---|---|
| 1. Application foundation | Laravel configuration, users, roles, and migrations | `composer.json`, `bootstrap/`, `database/migrations/` |
| 2. Authentication | Buyer/seller registration, login, logout | `AuthController`, auth views, `routes/web.php` |
| 3. Catalogue | Approved book browsing, search, detail pages | `BookController`, `Book`, book views |
| 4. Seller listings | Create, update, delete, and upload listing files | `SellerBookController`, seller book views |
| 5. Administration | Listing review, category/user management | `AdminController`, admin views |
| 6. Purchases | Checkout, price calculation, Library, PDF access | `PurchaseController`, `Purchase`, Library views |
| 7. Physical orders | Quantity, stock reservation, delivery, tracking, COD | purchase migrations, seller order/payment views |
| 8. Cancellation and refinements | Buyer request, seller review, AJAX state refresh | `CancellationController`, cancellation views |

An incremental approach leaves each domain visible in code and allows its rules to be reviewed independently. It also explains why the database has several migrations that extend the original listing and purchase records rather than a single frozen schema definition.

## 2.10 Data Flow Diagrams

The context diagram treats the bookstore as one application boundary. Buyers send registration, search, checkout, and cancellation information and receive catalogue, Library, payment-demo, and tracking responses. Sellers submit listings and send order updates, and receive their catalogue and order information. Administrators submit review and management actions and receive dashboards and record lists.

**Figure 2.1: System context diagram**

![Data flow diagram, context level](diagrams/context_dfd.png)

At Level 1, the application is divided into authentication, catalogue, listing review, purchase/fulfillment, and administration processes. The main data stores are the `users`, `categories`, `books`, and `purchases` tables. Book files live in storage rather than in the relational tables; database rows retain their storage paths.

**Figure 2.2: Level 1 data flow diagram**

![Data flow diagram, level 1](diagrams/level1_dfd.png)

These diagrams summarize the source-code responsibilities. They are not a network deployment diagram and do not imply an external payment or courier service, neither of which is integrated in this project.

<!-- INSERT BEFORE: # CHAPTER 4: CODING AND IMPLEMENTATION -->

## 3.5 Route Map and Access Boundaries

The route file groups endpoints by public access, authentication, and role. Most operations that change records use POST, PATCH, or DELETE methods. The web middleware applies session and CSRF behavior to the browser routes.

| Route group | Example paths | Access | Main operation |
|---|---|---|---|
| Public catalogue | `/`, `/books/{book}` | Visitor | List approved books and show a book detail |
| Authentication | `/login`, `/register`, `/logout` | Public or authenticated | Create a session or end one |
| Buyer | `/books/{book}/buy`, `/library` | Authenticated buyer | Purchase, browse Library, request cancellation |
| PDF actions | `/library/{purchase}/open`, `/download` | Owner of eligible paid PDF purchase | Stream or download private file |
| Seller catalogue | `/seller/catalogue`, `/seller/books` | Authenticated seller | Manage seller-owned listings |
| Seller fulfillment | `/seller/orders`, `/seller/payments` | Authenticated seller | View own orders, update delivery/payment |
| Admin | `/admin/*` | Authenticated admin | Review books; manage users, categories, purchases |

The route group is a first access boundary, not the only one. Route model binding identifies the requested record; controller code then verifies that the record is still in a state where the requested action is allowed. For example, a seller route does not authorize a seller to update another seller's purchase just because both users have the seller role.

## 3.6 Model-View-Controller Request Cycle

1. A browser requests a route or submits a form.
2. Laravel applies web middleware, session handling, CSRF checks, authentication, and role middleware as configured.
3. The route selects a controller action and may bind a model from a URL identifier.
4. The controller validates user-supplied values and checks ownership and business state.
5. Eloquent models and relationships read or update records. Transactions group changes that must succeed together.
6. The action returns a Blade view, redirect with a status message, JSON fragment, file stream, or an HTTP error response.
7. Blade renders escaped data and the browser displays the updated page or fragment.

| Layer | Project example | Responsibility |
|---|---|---|
| Route | `routes/web.php` | URL, method, middleware, route name |
| Controller | `PurchaseController` | Checkout, Library, success response, PDF authorization |
| Model | `Purchase` | Purchase fields, casts, relationships, state predicates |
| Middleware | `EnsureRole` | Role check before protected route execution |
| View | `resources/views/books/library.blade.php` | Render buyer purchase information and actions |
| Migration | `database/migrations/` | Define database schema and incremental changes |

## 3.7 Status Models and State Transitions

Book listing review is separate from purchase payment and delivery. A book can be pending, approved, or rejected. Only approved books are exposed by the public catalogue and purchase flow. A seller edit sends the listing back to pending review, so a changed listing is reviewed again before public use.

Purchase payment status records whether a purchase is pending, paid, refunded, or cancelled through application state. Delivery status records physical fulfillment progress. For a PDF, delivery status is normally `not_applicable`; for a physical order, the seller can progress through the fulfillment states implemented by the seller order controller. COD remains pending until the applicable delivery/payment confirmation step. A refunded status is a record in this application and does not send funds through a provider.

**Figure 3.5: Book listing, purchase, and fulfillment lifecycle**

![Book listing and purchase lifecycle diagram](diagrams/purchase_lifecycle.png)

Separating payment status from delivery status avoids treating shipment as proof of payment. A physical COD purchase can be pending payment while delivery progresses. A prepaid order may already have a paid state while delivery continues. Cancellation is another review state attached to a purchase rather than a replacement for all order history.

## 3.8 Storage Design and Uploaded Files

The application stores file paths in the database and file contents on Laravel storage disks. A cover image is stored on the public disk under a covers path. A PDF e-book is stored on the local private disk under an ebooks path. Physical books do not require a PDF path. The book form accepts a PDF only for PDF-format listings and validates a cover image when supplied.

| File type | Storage disk | Database field | Access behavior |
|---|---|---|---|
| Cover image | Public | `books.cover_path` | May be rendered in catalogue and seller views |
| E-book PDF | Private local | `books.pdf_path` | Streamed only after purchase ownership and paid-state checks |
| Generated cover fallback | Rendered view | No uploaded file required | Display fallback where a cover is absent |

The PDF authorization path checks user ownership, paid status, non-physical book format, and file existence. The response uses a private/no-store cache header and an inline or download disposition. Upload validation limits PDF size and accepted MIME extension; production deployment should also retain private filesystem permissions and backup the private disk.

## 3.9 Database Migration History

The current schema is the result of ordered migrations. Each migration has an `up` operation and a corresponding `down` operation where reversal is appropriate. A later migration adds physical-book support, including a dedicated index before the original composite unique key is removed. This migration sequence preserves the reasoning behind the schema rather than hiding it in a manually edited database.

| Migration purpose | Main schema change |
|---|---|
| Initial application tables | Users, categories, books, and purchases |
| Management fields | User active flag and optional purchase reference |
| Physical format | Format, stock, shipping fee, delivery state and address, tracking field |
| Payment methods | Payment method and pending default status |
| Tracking backfill | Add generated references to existing physical purchases missing one |
| GST data | Book tax rate/GSTIN and purchase-time tax snapshots |
| Cancellation review | Request reason, response, timestamps, reviewer FK, status index |
| Purchase quantity | Unsigned quantity with default of one |

Migration rollback has operational implications. A rollback can remove columns containing production data. Schema changes should be backed up and reviewed before being run against a live database. The backfill migration deliberately retains tracking numbers on rollback so existing references are not discarded.

## 3.10 Interface Navigation and Information Architecture

The public site begins at the book catalogue. A visitor can open a detail page and then sign in or register before purchasing. After login, navigation exposes role-appropriate destinations. Buyers use Library; sellers use catalogue, orders, and payments; administrators use dashboard, book review, users, categories, and purchases.

The portal layouts use shared navigation and sidebars to keep account actions consistent. Book detail and checkout dialogs keep purchase choices close to the selected listing. The buyer Library separates digital and physical purchases and can search/filter records. Seller order pages provide list and detail views so the seller can inspect the relevant buyer, book, quantity, and delivery state before changing fulfillment.

The interface includes interactive fragments for selected buyer and seller actions. A JSON response may include refreshed HTML for an order row or detail panel. When a request is stale—for example, a delivered order is opened in an old cancellation dialog—the response can refresh the displayed state rather than leave a misleading old form. Standard redirects and flash messages remain available for regular form requests.

<!-- INSERT BEFORE: # CHAPTER 5: SYSTEM TESTING -->

## 4.7 Authentication and Session Handling

`AuthController` handles registration, login, and logout. Registration validates account details and allowed Buyer/Seller role selection. Passwords are assigned through the User model's hashed cast. Login checks the supplied credentials, rejects disabled accounts at sign-in, regenerates the session identifier, and directs the user to an appropriate area. Logout invalidates the session and regenerates the CSRF token.

The login and registration POST routes use request throttling. The authenticated route group relies on Laravel's session authentication. The role middleware receives one or more allowed role names and returns 403 when the current account does not match. The current role middleware checks role but not `is_active` on every later request; this is a known operational limitation and is listed for follow-up.

## 4.8 Book Catalogue, Search, and Listing Review

The public `BookController` queries approved books for catalogue and detail pages. Search input is applied to supported book text fields, and format/category choices narrow the result set. A pending or rejected listing should not be treated as publicly purchasable. The detail action also checks availability before showing a book to a visitor.

The seller listing form validates book metadata, category, format, price, GST rate, tax ID, stock/shipping fields for physical items, and file uploads. Cover images have image and size rules; PDFs must be PDF files and are size-limited. A physical listing has no private PDF file. A seller create or edit action sets the review status to pending. The admin books page supplies approve and reject actions; approval makes a listing eligible for public catalogue use, while rejection keeps it unavailable.

The admin can delete a listing where the database constraints allow it. A seller can manage only their own books. The seller catalogue supports filter values such as format and stock state and displays sales summaries derived from related purchases. A listing's review status is visible to its seller so the seller can tell whether it needs revision or has been approved.

## 4.9 Checkout, Price Calculation, and Transaction Boundaries

Book pricing is calculated by `Book::pricing`. The method converts monetary values to integer paise for arithmetic, calculates the item subtotal, applies the stored GST rate, and adds a shipping charge only for the physical COD case defined by the application. The result contains quantity, subtotal, tax, shipping, final amount, and seller GSTIN. PDF quantity is fixed at one by application rules.

The browser may submit a quoted total to explain what the user accepted. The controller recalculates the current total from the current book record and rejects a stale quote. This prevents the browser from being the authority for price or tax. It also rejects an overlarge computed order total. The purchase record stores the amount and the related price breakdown so later book price changes do not rewrite the original purchase values.

For a physical order, checkout validates recipient name, phone, and address. A database transaction locks the book row, checks that the listing remains approved and that stock is sufficient, recalculates the price, decreases stock, and creates the purchase. If validation or record creation fails, the transaction does not leave a partial stock reduction. The purchase gets a tracking reference when it is created for a physical listing.

The prepaid branch is a demonstration flow. It can mark a purchase as paid in the application and show a success response. It is not connected to an external payment provider and does not verify a transaction callback. The COD branch saves a pending payment state and delivery details. Sellers can confirm eligible COD collection after the delivery requirement is met.

## 4.10 PDF Purchase Delivery

PDF purchase actions are available from the buyer Library and book display states. A request for an open or download route passes through the buyer role group and then `PurchaseController::authorizePdf`. The method requires the purchase to belong to the signed-in buyer, requires a paid status, rejects physical books, and checks that a stored file path exists on the private local disk.

The open route serves the file inline with PDF content type, private cache handling, and `nosniff`. The download route returns a download response and a filename based on the book title. An unauthorized buyer receives a denial rather than a public path to the file. A missing file returns not found. This design keeps the stored PDF out of public cover storage.

## 4.11 Physical Order Fulfillment and Cancellation

The seller order area scopes its queries through books owned by the current seller. Search and filters are applied to that seller's physical purchases. Delivery changes are validated against the available delivery status list and saved in a transaction while the relevant book and purchase records are locked. Payment confirmation is also constrained by the purchase status, delivery state, and pending cancellation state.

The buyer can submit one cancellation request for an eligible physical purchase before delivery, with a reason. The request is stored as pending, and seller fulfillment/payment changes are restricted while the request is under review. The seller can approve or reject the request and record a response. A rejection restores normal fulfillment. Approval of an unshipped order returns reserved stock once; a shipped order requires shipment interception or return resolution before approval. A paid order is marked refunded in the app; an unpaid COD order is cancelled without recording a refund.

**Figure 4.1: Physical order cancellation decision flow**

![Physical order cancellation decision flow](diagrams/cancellation_flow.png)

The controller returns a fresh state after selected JSON actions. This lets the buyer and seller views show the latest order state after approval, rejection, delivery, or payment collection. It also helps handle stale pages where the order changed in another browser session.

## 4.12 Seller and Administrator Operations

Seller operations include listing creation/editing/deletion, catalogue filters, book detail, order listing and detail, payment filters, delivery updates, payment confirmation, and cancellation review. The seller order data helper centralizes order filtering and the compact list/detail update response. It keeps purchase access associated with a seller-owned book.

Administrator operations include dashboard summaries, book approval queues, user role and active status management, category creation/deletion, purchase listing, and refund status updates. Category deletion nulls a book's category rather than deleting the listing. Admin actions use named routes under the `admin` prefix and role middleware. Account role changes should be made carefully because they change which protected route groups the user can enter.

## 4.13 Validation, Error Handling, and Security Controls

Validation occurs on the server even when the interface restricts input. Book rules limit title length, allowed format, price, GST rate, GSTIN shape, stock, shipping fee, image type/size, and PDF type/size. Checkout validates payment method, quantity, quoted total, recipient details, and eligibility. Cancellation validates reason length and seller decision. Eloquent binding and controller checks ensure that URLs do not substitute for ownership proof.

Laravel validation errors are returned to the form or dialog. Controllers use 403 for role/authorization failures, 404 for inaccessible records where appropriate, and 422 for invalid state changes. Transaction blocks protect order and stock changes. CSRF middleware protects state-changing browser requests. Output escaping in Blade helps prevent user-provided descriptions or names from becoming executable markup. Request throttles reduce repeated login, registration, checkout, cancellation, and PDF requests according to the configured route limits.

The project has no claim of a formal security audit. Production operation should review application debug settings, HTTPS, cookie security, file permissions, dependency updates, database credentials, backup encryption, and logging of sensitive data.

## 4.14 Installation, Configuration, and Operation

The repository README provides the project setup sequence. In a fresh local environment, install PHP dependencies with Composer, copy `.env.example` to `.env`, configure the database connection, generate an application key, run migrations and seeders as appropriate, create the storage link, install npm dependencies, build the front-end assets, and start the Laravel development server. The exact database name and credentials are environment-specific and should be kept out of this report.

`php artisan migrate --seed` runs the schema and configured seeders. The category seeder can establish catalogue categories. Demo data is provided for a demonstration environment and should be reviewed before being used outside local development. The public storage link is required for public cover images; private PDFs remain on the local private disk.

Before a public release, set production environment values, disable debug output, configure HTTPS, define database and storage backups, review file size limits and PHP upload settings, and plan for logs and monitoring. Test deployment migrations against a copy of the database before applying them to production. Configure an administrator account through a controlled process rather than leaving demonstration credentials in a public environment.

## 4.15 Controller and Service Method Reference

This reference connects request handlers with their decisions. It lists the main request methods and private helpers that enforce shared rules.

| Class and methods | Responsibility |
|---|---|
| `AuthController::create`, `registerForm` | Return login and registration pages |
| `AuthController::store` | Validate credentials, authenticate, reject inactive account, regenerate session |
| `AuthController::register` | Validate identity/password/role and create buyer or seller account |
| `AuthController::destroy` | End authentication session and rotate CSRF token |
| `BookController::index` | Bound search, validate format filter, return approved paginated catalogue |
| `BookController::show` | Restrict unpublished book visibility and load buyer's existing purchase state |
| `PurchaseController::index` | Scope Library to current buyer and apply supported filters |
| `PurchaseController::store` | Branch PDF/physical checkout, validate details, save purchase |
| `PurchaseController::confirmedPricing` | Require approved listing, recalculate amount, reject stale quote/large total |
| `PurchaseController::success`, `open`, `download` | Protect success page and private PDF responses |
| `PurchaseController::authorizePdf` | Enforce ownership, paid state, PDF format, and file existence |
| `SellerBookController::catalogue`, `show` | Seller-owned catalogue filters, sales summary, private book details |
| `SellerBookController::store`, `update`, `validateBook` | Validate listing metadata/files; edits return to pending review |
| `SellerBookController::orders`, `orderDetails` | Return seller-scoped physical order list and detail |
| `SellerBookController::payments` | Filter period, status, method, collection queue, and cancellation queue |
| `SellerBookController::updateDelivery` | Validate fulfillment transition and save inside a transaction |
| `SellerBookController::updatePayment` | Confirm eligible payment after ownership/state checks |
| `SellerOrderView::data`, `updated` | Build seller list data and refreshed JSON responses |
| `CancellationController::store` | Verify buyer ownership/eligibility and create a pending request |
| `CancellationController::update` | Verify seller ownership, review request, resolve stock and status |
| `AdminController::index`, `books`, `users`, `categories`, `purchases` | Build protected dashboards and management lists |
| `AdminController::approve`, `reject`, `destroyBook` | Review or remove a seller listing |
| `AdminController::updateUserRole`, `toggleUser` | Change account role/status while preventing self-change cases |
| `AdminController::storeCategory`, `destroyCategory` | Validate category name and manage categories |
| `AdminController::refund` | Record an application-level refund state where permitted |

Route groups and controller methods work together. A seller route requires the seller role, while `owned()` additionally checks the book's `seller_id`. A seller role alone does not authorize edits to another seller's record.

## 4.16 Blade View and Partial Inventory

Blade views separate shared layouts from role-specific content and reusable fragments. This inventory covers the main templates under `resources/views`.

| View group | Templates | Purpose |
|---|---|---|
| Shared storefront | `layouts/app`, `welcome` | Public page shell, shared navigation, entry page |
| Shared portal | `layouts/portal`, `layouts/profile-menu`, `layouts/sidebar*` | Account navigation and role portal shell |
| Authentication | `auth/login`, `auth/register` | Sign-in and buyer/seller registration |
| Public books | `books/index`, `books/show`, `books/cover` | Catalogue, detail, generated cover fallback |
| Checkout fragments | `books/checkout-dialog`, `checkout-pricing`, `price-breakdown` | Checkout form, price quote and explanation |
| Buyer purchases | `books/library`, `library-item`, `purchase-status` | Library list, purchase row, status and actions |
| Purchase success | `books/payment-success`, `payment-success-content` | Full page and JSON success fragment |
| Seller books | `seller/books/index`, `catalogue`, `details`, `dialog`, `fields`, `form`, `show` | Listing forms, catalogue, details and fragments |
| Seller orders | `seller/orders`, `orders/list`, `orders/details` | Fulfillment list, rows, and order detail |
| Seller payments | `seller/payments` | Collection queues, totals, filters and actions |
| Cancellation | `orders/cancellation-buyer`, `cancellation-seller`, `cancellation-status` | Request dialog, seller review, state display |
| Administration | `admin/layout`, `dashboard`, `books`, `users`, `categories`, `purchases` | Admin shell and marketplace management |

Shared partials reduce duplicated markup. A change to a price or status fragment should be reviewed in each page that includes it. Some seller and cancellation actions return refreshed fragments so the interface can show the latest state without a redirect.

## 4.17 Seed Data and Demonstration Environment

`DatabaseSeeder` calls category setup and demo-data seeding. The category seeder creates or updates catalogue category names. Demo data creates representative seller and buyer accounts, books, and a small set of purchases. The sample catalogue covers PDF and physical formats and includes locally themed categories and descriptions. Stable records use update-or-create behavior so repeated local seeding can refresh examples.

Seeders are for development and classroom demonstration, not a production account provisioning system. Before sharing a populated database, replace demonstration credentials, remove synthetic transactions that could be mistaken for real sales, and confirm sample PDF paths point to files that exist. This report does not publish demo passwords or `.env` values.

## 4.18 Configuration Checklist

| Configuration area | Setup responsibility | Review before deployment |
|---|---|---|
| Application key | Generate through Artisan for the target environment | Keep stable for encrypted data; do not publish |
| Database | Configure driver, host, database, username, and password | Use limited credentials and back up before migrations |
| Session/cache/queue | Select drivers appropriate to the host | Confirm storage/worker setup when using non-local drivers |
| Public storage | Create Laravel storage link for covers | Serve only intended public files |
| Private storage | Keep ebook PDFs on private local disk | Back up securely; never expose its path directly |
| Front-end assets | Install npm dependencies and build Vite assets | Serve built manifest and assets |
| Production mode | Set production environment and disable debug output | Confirm HTTPS, secure cookies, logs, monitoring, recovery |

Configuration values belong in environment-specific files and are omitted here. Migrations and web requests should use the intended environment consistently.

<!-- INSERT BEFORE: # CHAPTER 6: OUTPUT -->

## 5.5 Detailed Test Coverage Inventory

Feature tests are organized around checkout/payment, quantity, cancellation, catalogue, seller access, and Library behavior. The following matrix summarizes behaviors present in the test files. The matrix describes code coverage intent only; it does not report that the suite was executed while this report was prepared.

| Test domain | Representative checks in the repository |
|---|---|
| Payment methods | COD remains pending until delivery and collection; PDF COD is rejected; demo prepaid behavior is recorded |
| PDF access | Paid owner can open inline or download; another buyer is denied; pending and refunded states do not unlock a file |
| Physical stock | Invalid checkout leaves stock unchanged; quantity is checked; checkout reserves stock under a row lock |
| Tracking | Physical tracking references are generated uniquely; old physical orders missing a reference are backfilled |
| Price and GST | Server computes GST; rounding is checked; COD shipping is included under its rule; changed quote is rejected |
| Seller ownership | Seller cannot view another seller's order/payment; catalogue details remain private to owner |
| Cancellation | Paid cancellation is reviewed; COD cancellation does not create refund; shipped approval needs resolution; duplicates are blocked |
| Buyer Library | Filters, search, counts, and purchase details are scoped to the current buyer |
| Interactive updates | JSON responses refresh buyer rows, seller order details, and filtered lists with current state |
| Administration | Role access, book review, user/category/purchase management behavior is checked in relevant feature cases |

The repository's test fixtures use Laravel's testing utilities and an in-memory SQLite database as configured by `phpunit.xml`. The tests isolate records between cases with database refresh behavior. A local MySQL migration run may still reveal engine-specific behavior that an in-memory SQLite test does not reproduce, especially around schema alterations and row-level locking.

## 5.6 Expanded Test Case Catalogue

| ID | Scenario | Expected result |
|---|---|---|
| TC11 | Submit a book without a required PDF in PDF format | Validation rejects the listing |
| TC12 | Submit a physical listing without stock or shipping fee | Validation returns field errors |
| TC13 | Submit an unsupported/oversized cover or non-PDF ebook file | Upload is rejected and not attached to the listing |
| TC14 | Submit an invalid GSTIN or GST rate over the allowed limit | Validation rejects the tax data |
| TC15 | Edit a seller listing | Listing returns to pending review |
| TC16 | Buyer submits quantity above remaining stock | Checkout is rejected and stock remains unchanged |
| TC17 | Two checkout requests compete for the last copy | Locked stock check allows no oversell |
| TC18 | Buyer submits stale quoted total after price changes | Server rejects checkout and asks for updated review |
| TC19 | Buyer changes the book identifier to another seller's private record | Unauthorized data is not disclosed |
| TC20 | Open a PDF as its owner with a pending purchase | Access is denied |
| TC21 | Open a PDF from a refunded purchase | Access is denied |
| TC22 | Attempt to use a PDF route for a physical-book purchase | Access is denied |
| TC23 | Approve cancellation of unshipped paid order | Purchase is marked refunded in app and reserved stock returns once |
| TC24 | Approve cancellation of pending COD order | Purchase is cancelled and no refund status is recorded |
| TC25 | Approve cancellation after shipment without resolution | Request is rejected pending interception/return resolution |
| TC26 | Seller rejects cancellation without a required reason | Validation requires a response |
| TC27 | Seller tries to review another seller's cancellation | Access is denied |
| TC28 | Buyer opens a delivered order in an old cancellation form | Fresh state replaces the stale action |
| TC29 | Admin deletes a category with books | Books remain and category links become null |
| TC30 | A guest attempts an admin or seller route | Authentication/role gate blocks access |

## 5.7 Manual Acceptance Walkthroughs

The following walkthroughs can be performed in a local demonstration environment after seed data and administrator access are configured. They are procedural review steps, not results recorded by this report.

### PDF Purchase Walkthrough

Open the catalogue as a visitor, find an approved PDF book, sign in as a buyer, review the book detail and displayed price, and submit the prepaid demonstration checkout. Confirm that the purchase appears in Library with paid state. Use the open and download actions for that buyer, then sign in as a different buyer and confirm that the same purchase is not accessible.

### Physical COD Walkthrough

Sign in as a buyer, select an approved physical book, choose a quantity within stock, enter a recipient name, phone, and address, and select COD. Confirm that stock decreases by the selected quantity and a tracking reference is shown. Sign in as the seller, move the order through valid delivery states, and verify that COD collection is not confirmed before the delivered condition required by the controller.

### Cancellation Walkthrough

From the buyer Library, request cancellation for an eligible physical order and enter a reason. Verify that the request appears as pending and that seller actions which conflict with review are blocked. Sign in as the seller and reject the request with a response; verify that delivery may resume. Repeat with an unshipped order and approve it; verify the correct paid/refunded or unpaid/cancelled result and stock restoration. For a shipped order, verify that shipment resolution is required.

### Administration Walkthrough

Submit a new listing as a seller and verify it is pending and not public. Review it as admin, approve it, and check the public catalogue. Test a rejected listing separately. Review user and category pages and confirm that a role-protected admin route is not available to a buyer.

## 5.8 Test Reporting and Evidence

An actual test report should include the command used, date, PHP/Laravel version, database driver, environment, result count, failures, and any skipped cases. Screenshots or logs should avoid passwords, private addresses, private PDFs, and environment secrets. The current document deliberately leaves pass/fail results unstated because no test run is being claimed. The project test suite is evidence of intended automated checks, not evidence that those checks passed in a particular deployment.

## 5.9 Source Test Method Index

The repository contains **58 named feature-test methods** across the three domain test files below, in addition to the default example feature test. Names show test intent and help locate assertions in source. They do not mean the suite passed; this report does not claim a test run.

### `QuantityCheckoutTest.php`

| Test method | Coverage intent |
|---|---|
| `test_multiple_prepaid_copies_update_totals_stock_and_sales` | Quantity, totals, inventory and seller summary |
| `test_cod_charges_delivery_once_and_rounds_gst_on_the_subtotal` | COD delivery fee and GST rounding |
| `test_prepaid_success_has_a_separate_private_screen_and_refresh_does_not_reorder` | Success screen privacy and refresh behavior |
| `test_pdf_success_screen_has_reading_actions_and_rejects_unpaid_or_refunded_orders` | PDF success state and action eligibility |
| `test_cod_orders_do_not_use_the_prepaid_success_screen` | Correct COD output branch |
| `test_invalid_or_unavailable_quantities_never_reserve_stock` | Invalid quantity does not decrement stock |
| `test_second_buyer_cannot_buy_more_than_the_remaining_stock` | Remaining-stock boundary |
| `test_cancelling_restores_the_entire_quantity_once` | Whole quantity returns once |
| `test_pdf_does_not_allow_multiple_copies_and_stale_quotes_are_rejected` | PDF quantity and quote integrity |

### `CancellationTest.php`

| Test method | Coverage intent |
|---|---|
| `test_paid_cancellation_requires_review_and_restores_stock_once` | Paid decision and one-time stock return |
| `test_unpaid_cod_is_cancelled_without_recording_a_refund` | COD cancellation state |
| `test_rejection_requires_a_reason_and_resumes_delivery` | Seller response and fulfillment resumption |
| `test_delivered_pdf_and_closed_orders_cannot_request_cancellation` | Ineligible format/status rejection |
| `test_shipped_approval_requires_interception_and_does_not_restock_in_transit` | Shipped-order resolution |
| `test_cancellation_endpoints_enforce_buyer_and_seller_ownership` | Buyer/seller ownership checks |
| `test_duplicate_requests_and_payment_changes_are_blocked_during_review` | Pending request lockout |
| `test_order_list_is_compact_and_live_detail_changes_after_approval` | Seller list/detail refresh |
| `test_rejection_updates_order_detail_and_access_is_scoped` | Rejection result and record scope |
| `test_pending_request_pagination_stays_valid_after_the_last_page_changes` | Pagination after state changes |
| `test_buyer_ajax_request_returns_updated_row_and_dialog_without_a_redirect` | Buyer JSON fragment update |
| `test_stale_delivered_order_updates_buyer_display_instead_of_leaving_the_old_form` | Stale buyer dialog behavior |
| `test_ajax_validation_preserves_the_form_and_never_returns_another_buyers_order` | Error response and privacy |
| `test_seller_action_response_contains_the_fresh_detail_and_filtered_list` | Seller refreshed response |
| `test_rejection_delivery_and_collection_each_return_a_fresh_snapshot` | Consistent update snapshots |
| `test_reason_validation_preserves_the_buyer_dialog_context` | Buyer validation context |

### `PaymentAndOrderTest.php` — Payment and Access

| Test method | Coverage intent |
|---|---|
| `test_cod_is_pending_until_delivery_and_collection` | COD payment lifecycle |
| `test_prepaid_shipping_requires_receipt_confirmation` | Prepaid fulfillment precondition |
| `test_pdf_rejects_cod_and_demo_payment_unlocks_download` | PDF payment choice and demo access |
| `test_demo_prepaid_payment_creates_paid_physical_order` | Physical prepaid status |
| `test_existing_pending_pdf_can_complete_demo_payment` | Pending PDF completion path |
| `test_pdf_opens_inline_only_for_the_paid_owner` | Authorized inline access |
| `test_invalid_checkout_does_not_reserve_stock` | Atomic invalid checkout |
| `test_sellers_cannot_access_other_sellers_orders_or_payments` | Seller ownership boundary |
| `test_refunded_orders_cannot_ship_and_pending_orders_cannot_be_refunded` | Invalid state transitions |
| `test_tracking_numbers_are_unique_and_existing_orders_are_backfilled` | Tracking generation and backfill |
| `test_library_filters_search_and_counts_are_scoped_to_the_buyer` | Buyer Library privacy/filtering |
| `test_storefront_shows_owned_pdf_actions_instead_of_payment` | Owned-book presentation |
| `test_storefront_distinguishes_pending_and_refunded_pdfs` | PDF state presentation |
| `test_storefront_physical_orders_offer_tracking_and_explicit_reorder` | Physical order output |
| `test_gst_is_calculated_on_the_server_and_saved_with_the_order` | Server GST and purchase snapshot |
| `test_pdf_gst_rounds_to_paise_and_has_no_shipping` | PDF price rule |
| `test_prepaid_has_free_delivery_and_cod_keeps_the_charge_with_gst` | Payment-method shipping rule |
| `test_changed_checkout_total_is_rejected_before_reserving_stock` | Stale quote before stock change |
| `test_sellers_can_save_gst_and_invalid_tax_fields_are_rejected` | Seller tax form validation |

### `PaymentAndOrderTest.php` — Catalogue and Seller Interface

| Test method | Coverage intent |
|---|---|
| `test_seller_catalogue_and_book_details_show_sales_and_collections` | Seller sales summary |
| `test_seller_book_details_are_private_and_empty_books_render` | Seller privacy and empty state |
| `test_seller_details_dialog_loads_fragments_and_updates_without_redirecting` | Seller AJAX details |
| `test_catalogue_search_and_filters_combine_without_exposing_other_sellers` | Seller catalogue scope |
| `test_catalogue_pagination_preserves_search_and_filters` | Query persistence across pages |
| `test_add_book_is_a_catalogue_dialog_and_new_books_return_to_catalogue` | Listing dialog flow |
| `test_add_book_validation_reopens_dialog_and_pdf_upload_still_works` | Form errors and file upload |
| `test_order_status_counts_cover_all_orders_and_remain_visible_when_filtered` | Queue/status counts |
| `test_seller_dashboard_highlights_real_work_and_collections` | Dashboard operational summaries |
| `test_seller_order_search_and_ready_collections_remain_private` | Seller search and privacy |
| `test_storefront_keeps_public_layout_with_profile_menu_and_format_filters` | Public layout and format filter |
| `test_payment_queues_keep_requests_separate_from_collectable_cod` | Separate review and collection queues |
| `test_cancelled_delivery_cannot_be_marked_paid` | Closed-order payment guard |
| `test_payment_filters_and_checkout_views` | Filter and checkout view behavior |

## 5.10 Limits of Automated Coverage

Feature tests inspect controller responses, state changes, and selected rendered views. They do not establish production reliability by themselves. The repository has no browser-driven suite for every visual state, load-test results, payment-provider sandbox result, courier integration tests, formal accessibility audit, or database restore drill. Those require environments beyond local feature tests.

The two Laravel example tests are framework starter coverage, not bookstore business checks. Test names are navigation aids; assertions and setup inside each method define the actual coverage. A release review should inspect assertions, run the suite, record output, and add checks for deployment database and storage configuration.

## 6.9 Buyer Operating Guide

1. Open the catalogue and use search or format filters to locate a title.
2. Open book details and review format, price, seller, category, and availability.
3. Register as a buyer or sign in. Public registration permits buyer or seller, not admin role selection.
4. Choose a purchase option. For a physical book, select quantity and enter delivery name, phone, and address. PDF quantity is one.
5. Review subtotal, GST, shipping rule, and total. Submit only after confirming the current amount.
6. For prepaid demo checkout, review the success page and Library record. For COD, payment remains pending until delivery/collection rules are met.
7. Search or filter Library to find a purchase. Use PDF actions only for eligible paid PDF records.
8. For an eligible physical order, submit one cancellation request with a reason and check its state after seller review.

Buyers should not share credentials or private PDF URLs. Delivery address and phone are personal information and should be entered only in the checkout form.

## 6.10 Seller Operating Guide

1. Sign in using a seller account and open the seller catalogue.
2. Create a listing with title, optional author/description/category, price, format, and tax details.
3. For PDF format, upload a valid PDF. For physical format, provide stock and shipping fee; the PDF field is not used. Add an optional cover image.
4. Submit and wait for admin approval. Editing returns a listing to pending review.
5. Use catalogue filters and dashboard summaries to find pending books, stock, sales, and collection work.
6. Search orders by book, buyer, tracking reference, or numeric order ID.
7. Update physical delivery using allowed states. Confirm COD collection only after delivery meets the controller's requirement.
8. Review cancellation and collection queues separately. Add a response when rejecting. Resolve shipment before approving a shipped order.

The seller should verify stock and shipping data before submission. Checkout protects database consistency, but cannot verify physical shelf quantity.

## 6.11 Administrator Operating Guide

1. Sign in with an administrator account provisioned through a controlled setup process.
2. Review dashboard counts for users, sellers, books, pending listings, sales, and recent records.
3. Inspect each pending book's details, format, files, price, and seller before approval or rejection.
4. Review user roles and active status. Controller guards prevent some self role/status changes.
5. Add unique category names. Deleting a category keeps books but clears their category link.
6. Review purchases. A refund action changes application status only; it does not transmit money.
7. Confirm each change in the relevant management list and contact the seller when correction is needed.

Administrator access is broad. Use a dedicated account and avoid granting admin role to buyer/seller accounts unless intended by policy.

## 6.12 Troubleshooting Guide

| Symptom | Likely cause | First check |
|---|---|---|
| Book missing from public catalogue | Listing pending/rejected or active filter | Review state and selected filters |
| Seller cannot edit a book | Wrong role or book belongs to another seller | Account role and `seller_id` |
| PDF upload rejected | Wrong format, size, or missing file | PDF selected, file type, server upload limit |
| Physical checkout says no stock | Null/zero stock or quantity too large | Listing format and current stock |
| Checkout reports changed price | Price/tax/shipping changed after page load | Refresh and review current total |
| PDF cannot be opened | Pending/refunded purchase, wrong owner/format, missing file | Owner, state, format, private storage |
| COD cannot be marked paid | Not delivered or cancellation pending | Delivery state and cancellation queue |
| Cancellation option is absent | Order delivered/closed or request already submitted | Latest Library state |
| Cover image is broken | Missing storage link or invalid path | `storage:link` and public disk permissions |
| Admin page forbidden | Current account lacks admin role | Account role and active session |

Start troubleshooting from the current server response and record state. Avoid manually editing an in-progress purchase; use supported actions or make a backed-up correction with an audit record.

<!-- INSERT BEFORE: # CHAPTER 7: LIMITATIONS, CONCLUSION, AND FUTURE SCOPE -->

## 6.6 Public Catalogue and Book Detail Output

The storefront is the first public output. Its catalogue page presents approved books, search and format controls, and book cards/details. A visitor can inspect book information without an account. The purchase action routes the visitor into authentication when needed. A cover image is shown where present; the view includes a generated fallback for listings without a cover.

The book detail output distinguishes format. A PDF listing can expose the e-book purchase action and explains its digital nature. A physical listing presents stock and shipping-related information and requires delivery details at checkout. Owned purchase states can replace a generic purchase button with the buyer's Library or relevant status action. The code's view fragments for price breakdown, checkout dialog, payment success, and status help keep the purchase interaction consistent.

| Page/template | Information shown | Main action |
|---|---|---|
| `books.index` | Approved listing cards, search and format/category controls | Open a book or begin purchase after sign-in |
| `books.show` | Description, author, price, format, availability and purchase state | Open checkout or return to catalogue |
| `books.checkout-dialog` | Contact/delivery fields and payment choice | Submit validated purchase request |
| `books.price-breakdown` | Subtotal, GST, shipping, total and seller tax snapshot | Review the server-confirmed quote |

## 6.7 Buyer, Seller, and Admin Output Pages

### Buyer Output

The buyer Library is the private record of purchases. Search and type/status filters help find an order. PDF records show open/download actions only when the purchase is paid. Physical records show quantity, recipient/delivery details, payment state, tracking number, and delivery progress. Eligible physical records can show a cancellation dialog. Success output after a prepaid demonstration provides the purchase reference and next step.

### Seller Output

The seller catalogue lists that seller's own books with review state, format, stock, and sales summary. Create/edit forms adapt fields to PDF versus physical format and display validation errors. Seller order lists and details show orders for the seller's own books. Payment pages filter purchase states and expose only actions that meet the payment/delivery state rules. Cancellation requests appear for seller review with buyer reason and a response control.

### Administrator Output

The admin dashboard summarizes marketplace activity. Book management separates pending review from approved/rejected items and provides review actions. User management displays role and active state. Category management adds or removes categories. Purchase management lists transaction records and offers an application-level refund status action where permitted. These pages are role-protected and are not public catalogue pages.

| Role | Primary output pages | Private data boundary |
|---|---|---|
| Buyer | Library, payment-success, purchase status | Own purchases and eligible purchased PDFs |
| Seller | Catalogue, book details, orders, payments | Own books and purchases for those books |
| Admin | Dashboard, book review, users, categories, purchases | Marketplace management data |

## 6.8 End-to-End Output Examples

### Approved PDF

A seller creates a PDF listing. The listing waits for review; the admin approves it. A buyer opens the book detail, signs in, submits the prepaid demo flow, and sees the purchase in Library. The server marks the demo purchase paid and the PDF action becomes available. The file itself remains in private storage and is returned only after the ownership check.

### Physical Prepaid

A buyer chooses a physical listing and a quantity. The buyer enters delivery details. The server recalculates subtotal, GST and shipping, locks and checks stock, reduces available copies, and creates a purchase with tracking information. The prepaid demo state is recorded in the application. The seller then updates fulfillment while the buyer sees the delivery state in Library.

### Physical COD and Cancellation

A COD order starts with pending payment and physical delivery state. The seller moves the delivery forward. The buyer can request cancellation before the configured terminal delivery state. The seller's decision is stored with response and timestamps. If approved before shipment, the reservation can return to stock; if already shipped, interception/return is required. This output keeps the reason and resolution attached to the purchase record.

The examples describe expected code paths, not captured production transactions. Demonstration data may use fictional sample accounts and should not be mistaken for real customer records.

<!-- INSERT BEFORE: # BIBLIOGRAPHY -->

## 7.4 Operational Risks and Mitigations

| Risk | Possible effect | Practical mitigation |
|---|---|---|
| Demo payment mistaken for real payment | Unpaid order may be treated as settled | Label the demo clearly; add a verified provider callback before sales |
| Private PDF path exposed | Unauthorized copying of paid files | Keep PDFs on private disk; retain the owner/status controller check |
| Incorrect stock configuration | Overselling or unavailable inventory | Use checkout row lock; review stock before enabling a listing |
| Cancellation after dispatch | Stock or refund record may not match physical return | Require shipment resolution before approving shipped orders |
| Account role changed incorrectly | User receives unintended access | Restrict admin account management and audit role changes |
| Lost local storage | Covers or PDFs become unavailable | Back up both database and configured storage disks |
| Unreviewed schema change | Data loss or failed deploy | Review migration up/down behavior and test on a backup first |

These mitigations describe current controls and operational work still required. The application code cannot replace deployment-level backup, monitoring, HTTPS, secret management, and incident response.

## 7.5 Suggested Enhancement Roadmap

### Before Real Transactions

Integrate a payment provider, verify signed payment callbacks, make purchase state depend on verified provider events, and connect refunds to the provider. Add clear reconciliation logs so the seller can compare application records with provider settlements.

### Before Wider Public Use

Add email verification and password recovery, check account active status on every authenticated request, add rate and abuse monitoring, and review file-upload scanning and content delivery. Add deployment automation, restore-tested backups, structured logs, health checks, and production error handling.

### Marketplace Improvements

Add a multi-book cart if the business requires one order with several titles. Introduce a normalized order header plus order items if buyers need consolidated shipment, discounts, or per-item fulfillment. Add real courier integration, seller reports, exportable statements, review submission, and accessibility testing based on user feedback.

### Quality and Performance Improvements

Add pagination for large catalogues and admin lists, query/index review using realistic data, browser and mobile acceptance testing, and automated checks for deployment-specific database behavior. Set measurable response-time, availability, and recovery targets before operating the service publicly.

