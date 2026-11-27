
# ShopPN — E-Commerce Project

## Setup

1. Import the database:
   ```bash
   mysql -u root -p < database/shoppn.sql
   ```
2. Edit `core/db_cred.php` with your local MySQL credentials.
3. Point your web server (Apache/XAMPP/MAMP) at this folder so it is reachable at `http://localhost/shoppn/`.
4. Visit `http://localhost/shoppn/index.php` to access the home page.

## Project Features

- Customer registration and login
- Customer account management
- Product browsing and search
- Shopping cart management
- Product administration
- Order processing and payment flow

## Project Structure

- `database/` — Database files
- `core/` — Core configuration and database connection
- `classes/` — Data and business logic
- `controllers/` — Application controllers
- `actions/` — Form-processing actions
- `views/` — User interface pages
- `images/` — Product and customer images
- `js/` — JavaScript files

## Testing

- Register a customer account.
- Log out and log back in.
- Browse products and add items to the cart.
- Test the product administration features using an administrator account.
- Test the checkout and payment flow.

## Admin Account

To make an account an administrator, register normally and run the following SQL command in your database:

```sql
UPDATE customer
SET user_role = 1
WHERE customer_email = 'you@example.com';
```

Replace the email with the administrator's registered email address.
