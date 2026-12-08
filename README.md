# Hospital Management System

A Laravel 13 application with a public hospital website and separate administrator, doctor, nurse, receptionist, and patient portals. Application data is stored in the dedicated MySQL schema `hospital_management_new`.

## Open the local application

The Windows development setup uses Laravel Herd PHP 8.5 and MySQL 8.0.46. The preview is available at [http://127.0.0.1:8074](http://127.0.0.1:8074/) while the local PHP server and the dedicated MySQL process are running. MySQL listens on loopback port 3309 for this checkout. The installed MySQL service on port 3306 is independent of this setup.

Use the local administrator access file delivered alongside this project to sign in. The local database includes example departments, services and FAQs. Configure hospital identity and contact information in **Hospital settings**. Add authorized staff under **Staff accounts**, add each doctor's weekly availability, then publish the appropriate profiles. Public doctor profiles and booking times appear after that setup. Add hospital-approved photographs, facility descriptions and consented testimonials under **Website content**.

### Resume the local processes

Use these commands only after the relevant process has stopped. Run both from within the `hospital-management-system` project folder and keep the sessions open.

```powershell
$hospitalData = (Resolve-Path '../../work/hospital-mysql').Path
& 'C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqld.exe' --no-defaults "--datadir=$hospitalData" --port=3309 --bind-address=127.0.0.1 --mysqlx=OFF --console
```

```powershell
php artisan hospital:verify-database
php artisan serve --host=127.0.0.1 --port=8074
```

For IDE work, open this project directory in VS Code. Run `npm run dev` for Vite development or `npm run build` to refresh the compiled assets. The PHP server can run using Herd's PHP binary without registering a system-wide development domain.

## Application workflows

- Patients register or receive an account linked to their hospital patient number. The portal shows their appointments, released consultations, prescriptions, invoices, receipts, and notifications.
- Reception registers patients and walk-ins, manages bookings and check-ins, and views permitted billing and contact information.
- Doctors maintain weekly availability and manage their appointments, consultation records, and prescriptions.
- Nurses access their assigned patients, record vital signs and care notes, and read authorized clinical records.
- Administrators manage staff, departments, patient account linking, invoices, verified offline receipts, public content, reports, and hospital configuration.

Appointment slots last 30 minutes. A database unique constraint and a transaction that locks the doctor serialize slot reservation, rescheduling and availability changes. A successful cancellation releases the reserved time. State changes are checked on the server. All dates follow the configured hospital time zone.

Consultation records start in private mode. Doctors can release the patient-facing fields. Source attachments and internal notes stay in protected storage and are served only to authorized staff. The audit table records patient access, consultations, attachments, prescriptions, billing and administrative changes. A nurse's clinical access ends when the assignment is removed. Print buttons use browser print styles for prescriptions, invoices, receipts and reports.

## Verification

```powershell
php artisan hospital:verify-database
php artisan migrate:status
php artisan test
npm run build
```

The automated tests enforce an in-memory SQLite connection. Paystack test cases use HTTP fixtures to cover the integration without money movement. The local application and migration checks use MySQL.

## Deployment

Follow [the NairaHost deployment guide](DEPLOYMENT.md) for production environment settings, database setup, HTTPS, the public document root, email, Paystack, backups and rollback.

## Photography

The supplied photos illustrate healthcare settings and do not identify this hospital, its patients or its staff. Use hospital-approved images where the real facility or its clinicians are represented.

- Consultation photograph by Klaus Nielsen. [Pexels source](https://www.pexels.com/photo/doctor-showing-diagnosis-to-black-woman-patient-in-hallway-of-clinic-6303645/)
- Blood pressure consultation by Antoni Shkraba. [Pexels source](https://www.pexels.com/photo/a-patient-having-a-consultation-with-her-doctor-5214997/)
- Hospital corridor by adrian vieriu. [Pexels source](https://www.pexels.com/photo/hospital-beds-in-the-hallway-11660582/)
- Surgical team by Stéf -b. [Pexels source](https://www.pexels.com/photo/doctors-during-surgery-24022802/)

[Photo license](https://www.pexels.com/license/)
