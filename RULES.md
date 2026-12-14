
# SMART KOPERASI SYSTEM
## CODING RULES AND DEVELOPMENT STANDARDS

### 1. General Development Rules

- Follow the Laravel MVC architecture.
- Follow the 3-Tier Architecture.
- Use REST API for client-server communication.
- Use MySQL with the InnoDB storage engine.
- Keep frontend, backend, and database responsibilities separated.
- Follow the requirements defined in REQUIREMENTS.md.
- Follow the architecture defined in ARCHITECTURE.md.

### 2. Clean Code Standards

- Write readable and maintainable code.
- Use meaningful variable, function, and class names.
- Avoid duplicated code.
- Keep functions focused on a single responsibility.
- Avoid unnecessary complexity.
- Add comments only when necessary to explain important logic.
- Keep controllers focused on handling HTTP requests and responses.
- Place complex business logic in appropriate service classes.
- Use Laravel Eloquent ORM for database operations where appropriate.

### 3. Naming Conventions

#### PHP Classes
Use PascalCase.

Example:
- ProductController
- TransactionController
- ProductService

#### Methods and Variables
Use camelCase.

Example:
- calculateTotal()
- checkStock()
- productQuantity

#### Database Tables
Use plural snake_case.

Example:
- users
- categories
- products
- transactions
- transaction_details
- stock_movements

#### Database Columns
Use snake_case.

Example:
- product_name
- stock_quantity
- unit_price
- transaction_date
- created_at

#### API Endpoints
Use lowercase plural resource names.

Example:
- GET /api/products
- POST /api/products
- GET /api/products/{id}
- PUT /api/products/{id}
- DELETE /api/products/{id}
- POST /api/transactions

### 4. Database Rules

- Use Laravel migrations to create and modify database structures.
- Define primary keys and foreign keys appropriately.
- Use database constraints to maintain data integrity.
- Use appropriate indexes for frequently queried columns.
- Use InnoDB to support ACID transactions.
- Never modify production database structures manually.
- Use Eloquent relationships where appropriate.

### 5. ACID Transaction Rules

All checkout operations must follow ACID principles.

#### Atomicity
- A multi-item checkout must succeed completely or fail completely.
- Use Laravel DB::transaction().
- Roll back all changes if any item fails validation or processing.

#### Consistency
- Stock quantities must never become negative.
- Transaction totals must be calculated from trusted database prices.
- Database relationships and constraints must remain valid.

#### Isolation
- Use database row locking through lockForUpdate() when validating and updating stock.
- Perform stock validation and mutation inside the same database transaction.
- Prevent simultaneous checkout requests from overselling inventory.

#### Durability
- Commit data only after all checkout operations succeed.
- Successfully committed transactions must be stored permanently.

### 6. Multi-Item Checkout Rules

The checkout process must follow this sequence:

1. Validate the incoming transaction request.
2. Start a database transaction.
3. Normalize and validate the requested product quantities.
4. Lock the relevant product records.
5. Check the stock availability of every requested product.
6. Calculate the transaction total using database prices.
7. Create the transaction record.
8. Create transaction detail records.
9. Reduce product stock.
10. Record stock movements.
11. Commit the database transaction.

If any operation fails:
- Roll back the entire database transaction.
- Do not leave partially updated inventory.
- Return a clear error response.

### 7. Security Rules

- Validate all incoming API requests.
- Use authentication middleware for protected endpoints.
- Apply role-based authorization.
- Never store passwords in plain text.
- Use Laravel password hashing.
- Never expose database credentials or secret keys.
- Store environment-specific settings in the .env file.
- Never trust transaction totals or stock values sent by the frontend.

### 8. API Response Standards

Use consistent JSON response structures.

Successful response example:

{
    "success": true,
    "message": "Transaction completed successfully",
    "data": {}
}

Failed response example:

{
    "success": false,
    "message": "Insufficient stock",
    "data": null
}

Use appropriate HTTP status codes:
- 200: Successful request.
- 201: Resource created.
- 400: Invalid request.
- 401: Unauthenticated.
- 403: Unauthorized.
- 404: Resource not found.
- 422: Validation error.
- 500: Internal server error.

### 9. Testing Rules

- Test all CRUD operations.
- Test successful multi-item checkout.
- Test insufficient stock scenarios.
- Test complete rollback when one item fails.
- Test empty shopping cart requests.
- Test invalid product IDs and quantities.
- Test simultaneous checkout requests.
- Verify database state after failed transactions.
- Use Laravel automated tests and Postman API testing.

### 10. Version Control Rules

- Use Git for version control.
- Write clear and descriptive commit messages.
- Do not commit .env files.
- Include .env.example in the repository.
- Keep the main branch stable.
- Commit changes regularly.

### 11. Documentation Rules

- Keep README.md updated.
- Document API endpoints.
- Document database relationships.
- Explain critical transaction logic.
- Keep REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, and TASKS.md consistent.
