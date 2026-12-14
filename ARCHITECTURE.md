
# SMART KOPERASI SYSTEM
## SYSTEM ARCHITECTURE DOCUMENT

### 1. Architecture Overview

Smart Koperasi uses a 3-Tier Architecture consisting of:

1. Client Application
2. Business Logic (MVC REST API)
3. Relational Database

The architecture separates the user interface, business processes, and data storage to improve maintainability, security, and data integrity.

### 2. Technology Architecture

#### Tier 1: Client Application
Technology: Vue.js 3

Responsibilities:
- Provide the cashier user interface.
- Display product inventory.
- Manage shopping cart state.
- Display transaction totals.
- Send requests to the Laravel REST API.
- Display API responses and error messages.

#### Tier 2: Business Logic
Technology: Laravel 13 (PHP 8.5)

Architecture: MVC REST API

Responsibilities:
- Handle API routing.
- Process application requests through controllers.
- Manage data through Eloquent models.
- Validate business rules.
- Handle authentication and authorization.
- Calculate transaction totals on the server.
- Execute atomic database transactions.
- Prevent race conditions during stock updates.
- Return JSON responses to the client.

#### Tier 3: Relational Database
Technology: MySQL (InnoDB)

Responsibilities:
- Store user information.
- Store product and inventory data.
- Store sales transactions.
- Store transaction details.
- Record stock movements.
- Maintain relational integrity.
- Support ACID transactions.

### 3. System Architecture Diagram

```mermaid
flowchart TD
    A["Vue.js Client Application"] -->|"HTTP Request / JSON"| B["Laravel REST API"]
    B --> C["API Routes and Middleware"]
    C --> D["Controllers"]
    D --> E["Business Logic and Validation"]
    E --> F["Eloquent Models"]
    F --> G[("MySQL Relational Database")]
    G --> F
    F --> D
    D -->|"JSON Response"| A
```

### 4. Database Design (ERD)

The relational database consists of the following main entities:

#### Users
Stores cashier and administrator accounts.

#### Categories
Stores product categories.

#### Products
Stores product information, prices, and available stock.

#### Transactions
Stores sales transaction headers and cashier information.

#### Transaction Details
Stores individual products and quantities within each transaction.

#### Stock Movements
Records inventory changes caused by sales and stock adjustments.

### 5. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ TRANSACTIONS : creates
    USERS ||--o{ STOCK_MOVEMENTS : performs
    CATEGORIES ||--o{ PRODUCTS : contains
    TRANSACTIONS ||--|{ TRANSACTION_DETAILS : contains
    PRODUCTS ||--o{ TRANSACTION_DETAILS : included_in
    PRODUCTS ||--o{ STOCK_MOVEMENTS : records
    TRANSACTIONS ||--o{ STOCK_MOVEMENTS : generates
```

### 6. Data Flow

#### 6.1 Product Management
1. Cashier or administrator accesses the application.
2. Vue.js sends a request to the Laravel API.
3. Laravel validates the request.
4. The controller processes the operation.
5. Eloquent interacts with MySQL.
6. Laravel returns a JSON response.

#### 6.2 Sales Transaction
1. Cashier selects multiple products.
2. Vue.js sends product IDs and quantities to the API.
3. Laravel validates the transaction request.
4. Laravel starts a database transaction.
5. The system locks relevant product records.
6. The system checks stock availability for all requested products.
7. The backend calculates the total transaction amount.
8. The system creates the transaction and transaction details.
9. Product stock is reduced and stock movements are recorded.
10. The database transaction is committed.
11. Laravel returns the transaction result.

#### 6.3 Failed Transaction and Rollback
If any requested product has insufficient stock or a database operation fails:

- The transaction is rolled back.
- All stock changes are reverted.
- No partial transaction is committed.
- The API returns a clear error response.

### 7. Transaction Integrity

The system implements ACID principles:

- Atomicity: All items succeed together or all changes are rolled back.
- Consistency: Database constraints and business rules remain valid.
- Isolation: Concurrent transactions are controlled using database row locking.
- Durability: Committed transactions are permanently stored.

MySQL InnoDB is used to support transactional operations.

### 8. API Communication

The client communicates with the backend through REST API endpoints.

Data format: JSON

Communication protocol: HTTP

The backend is responsible for validating requests and calculating transaction totals. The frontend must not be trusted to determine final stock availability or transaction totals.

### 9. Security Architecture

- Authentication for protected endpoints.
- Role-based authorization.
- Server-side input validation.
- Secure password hashing.
- Database transaction protection.
- Controlled access to inventory and sales operations.

### 10. Architecture Goals

- Separation of presentation, business logic, and data storage.
- Maintainable MVC backend.
- Consistent relational database.
- Secure API communication.
- Reliable multi-item transaction processing.
- Prevention of inventory inconsistency and overselling.
