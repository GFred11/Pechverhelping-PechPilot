# Database pechverhelping: tabellen en kolommen


## assistance_call

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_subscription_vehicle_id | int(11) | YES | index | NULL | subscription_vehicle.id |
| fk_employee_id | int(11) | YES | index | NULL | employee.id |
| status | enum('requested','assigned','en_route','on_site','completed','cancelled','accepted','solved','open') | YES |  | 'requested' |  |
| requested_at | datetime | YES |  | NULL |  |
| accepted_at | datetime | YES |  | NULL |  |
| completed_at | datetime | YES |  | NULL |  |
| cancelled_at | datetime | YES |  | NULL |  |
| breakdown_address | varchar(255) | YES |  | NULL |  |
| latitude | decimal(9,6) | YES |  | NULL |  |
| longitude | decimal(9,6) | YES |  | NULL |  |
| problem_description | varchar(255) | YES |  | NULL |  |
| call_no_in_year | int(11) | YES |  | NULL |  |
| extra_fee_incl_vat | decimal(10,2) | YES |  | NULL |  |
| resolution_type | enum('repaired','towed','none') | YES |  | 'none' |  |
| tow_destination | varchar(255) | YES |  | NULL |  |
| resolution_notes | varchar(255) | YES |  | NULL |  |

`open`, `accepted` en `solved` blijven toegestaan voor bestaande data; `AssistanceCall` leest die als respectievelijk `requested`, `assigned` en `completed`.

## categories

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(10) unsigned | NO | PK | auto_increment |  |
| name | varchar(100) | NO | UNIQUE |  |  |

## customer

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_user_id | int(11) | YES | index | NULL | users.id |
| customer_no | varchar(255) | YES |  | NULL |  |
| street | varchar(255) | YES |  | NULL |  |
| house_no | varchar(255) | YES |  | NULL |  |
| city | varchar(255) | YES |  | NULL |  |
| postal_code | varchar(255) | YES |  | NULL |  |

## employee

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_user_id | int(11) | YES | index | NULL | users.id |
| employee_no | varchar(255) | YES |  | NULL |  |
| is_available | tinyint(1) | YES |  | NULL |  |

## employee_payout

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_assistance_call_id | int(11) | YES | index | NULL | assistance_call.id |
| fk_employee_id | int(11) | YES | index | NULL | employee.id |
| amount | decimal(10,2) | YES |  | NULL |  |
| paid_at | datetime | YES |  | NULL |  |

## invoice

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| invoice_no | varchar(255) | YES |  | NULL |  |
| fk_customer_id | int(11) | YES | index | NULL | customer.id |
| invoice_date | datetime | YES |  | NULL |  |
| due_date | datetime | YES |  | NULL |  |
| subtotal_excl_vat | decimal(10,2) | YES |  | NULL |  |
| vat_amount | decimal(10,2) | YES |  | NULL |  |
| total_incl_vat | decimal(10,2) | YES |  | NULL |  |
| status | enum('paid','cancelled','open') | YES |  | 'open' |  |

## invoice_line

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_subscription_id | int(11) | YES | index | NULL | subscription.id |
| fk_invoice_id | int(11) | YES | index | NULL | invoice.id |
| fk_assistance_call_id | int(11) | YES | index | NULL | assistance_call.id |
| description | varchar(255) | YES |  | NULL |  |
| quantity | int(11) | YES |  | NULL |  |
| unit_price_excl_vat | decimal(10,2) | YES |  | NULL |  |
| vat_rate | decimal(5,2) | YES |  | NULL |  |
| total_excl_vat | decimal(10,2) | YES |  | NULL |  |

## payment

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_invoice_id | int(11) | YES | index | NULL | invoice.id |
| paid_at | datetime | YES |  | NULL |  |
| amount | decimal(10,2) | YES |  | NULL |  |
| method | enum('none','card','transfer','online') | YES |  | 'none' |  |
| reference | varchar(255) | YES |  | NULL |  |

## products

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(10) unsigned | NO | PK | auto_increment |  |
| category_id | int(10) unsigned | NO | index |  | categories.id |
| name | varchar(150) | NO |  |  |  |
| description | text | NO |  |  |  |
| price | decimal(10,2) | NO |  |  |  |
| image | varchar(255) | NO |  |  |  |
| created_at | timestamp | NO |  | current_timestamp() |  |

## subscription

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_customer_id | int(11) | YES | index | NULL | customer.id |
| status | enum('pending','active','expired','cancelled','inactive') | YES |  | 'inactive' |  |
| start_date | datetime | YES |  | NULL |  |
| end_date | datetime | YES |  | NULL |  |
| paid_at | datetime | YES |  | NULL |  |
| vat_rate | decimal(5,2) | YES |  | NULL |  |
| included_calls | int(11) | YES |  | NULL |  |
| cancellation_req_at | datetime | YES |  | NULL |  |

## subscription_vehicle

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_vehicle_id | int(11) | YES | index | NULL | vehicle.id |
| fk_subscription_id | int(11) | YES | index | NULL | subscription.id |
| discount_rate | decimal(5,2) | YES |  | NULL |  |
| annual_price_excl_vat | decimal(10,2) | YES |  | NULL |  |

## users

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| email | varchar(255) | NO | UNIQUE |  |  |
| password_hash | varchar(255) | YES |  | NULL |  |
| role | enum('customer','employee','admin','user') | YES |  | 'user' |  |
| first_name | varchar(255) | YES |  | NULL |  |
| last_name | varchar(255) | YES |  | NULL |  |
| phone | varchar(255) | YES |  | NULL |  |
| is_active | tinyint(1) | YES |  | NULL |  |
| created_at | datetime | YES |  | NULL |  |

## vehicle

| Kolom | Type | Null | Sleutel | Default | Verwijst naar |
|---|---|---|---|---|---|
| id | int(11) | NO | PK | auto_increment |  |
| fk_customer_id | int(11) | YES | index | NULL | customer.id |
| licence_plate | varchar(255) | YES |  | NULL |  |
| brand | varchar(255) | YES |  | NULL |  |
| model | varchar(255) | YES |  | NULL |  |
| year | int(11) | YES |  | NULL |  |
| fuel_type | enum('electricity','gasoline','diesel','LPG','CNG','none') | YES |  | 'none' |  |
| vehicle_type | enum('sedan','hatchback','SUV','coupe','estate car','MPV','motorcycle','quad','none') | YES |  | 'none' |  |
