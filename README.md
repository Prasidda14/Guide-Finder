# Guide Finder

A full-stack web platform connecting tourists with professional tour guides 
across Nepal.

## Walkthrough

| Home | Sign in |
| --- | --- |
| ![Welcome screen](docs/welcome.png) | ![Sign-in form](docs/login.png) |

Try a booking with two local test accounts. Register a guide, complete the guide profile, then use a separate browser session to register a traveller. Browse guides, choose a date and send a request. Return to the guide dashboard to accept or reject it, then check the booking status as the traveller.

## Database

```mermaid
erDiagram
    USERS ||--o{ GUIDES : "user_id"
    USERS ||--o{ BOOKINGS : "traveller_id"
    USERS ||--o{ BOOKINGS : "guide_id"
    USERS {
        int id PK
        string user_type
        string username
    }
    GUIDES {
        int id PK
        int user_id FK
        string city
        string specialization
    }
    BOOKINGS {
        int id PK
        int traveller_id FK
        int guide_id FK
        date booking_date
        string status
    }
```

Both booking IDs reference `users.id`. The separate `guides` table stores details such as specialization and daily rate. See the [SQL schema](TouristGuide/Database.sql).

## Local setup

Use PHP with MySQLi and a local MySQL server. From the repository root, open the MySQL client and run:

```sql
SOURCE TouristGuide/Database.sql;
```

Check the database connection variables in the PHP pages against your local configuration. The sample pages assume a local development database. Keep the demo on localhost and use fictional data.

```bash
php -S 127.0.0.1:8000 -t TouristGuide
```

Open [the welcome page](http://127.0.0.1:8000/index.php). The screenshots show the guest templates. A running database is required for sign-in and bookings.

## Author


**Prasidda Khadka** · [LinkedIn](https://www.linkedin.com/in/prasidda-khadka/) · [GitHub](https://github.com/Prasidda14)
