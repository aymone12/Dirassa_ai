# Dirassa AI — Project Resume / AI Handoff Prompt

Dirassa AI is a Moroccan BAC preparation SaaS platform built with Laravel, Inertia, React, Tailwind CSS, MySQL, and AI integrations. The platform helps students prepare for BAC exams using AI tutoring, adaptive exercises, course videos, smart summaries, study planning, email verification, subscriptions, multilingual UI, and role-based access control.

Use this document as the main project summary when giving the project to another AI assistant, developer, or reviewer.

For the full dashboard rebuild specification and step-by-step Cursor instructions, see:

```text
CURSOR_MASTER_PROMPT.md
```

## Product Vision

Dirassa AI is designed to become a professional Moroccan BAC learning platform. The goal is to provide students with a modern SaaS experience for exam preparation, combining structured content, AI support, adaptive practice, multilingual access, and secure user management.

The platform should feel like a polished education SaaS, not a simple school project.

## Current Stack

- Backend: Laravel with Breeze and Inertia
- Frontend: React with Inertia.js
- Styling: Tailwind CSS
- Animation: Framer Motion, Three.js, custom WebGL visual components
- Database: MySQL
- Auth: Laravel Breeze with custom additions
- Permissions: Spatie Laravel Permission
- Mail: Gmail SMTP
- Queue: Laravel database queue
- AI: Mistral/OpenAI-compatible service integration
- Payments: Local subscription and checkout flow
- Languages: French, Arabic, English

## Brand and Design Direction

The project uses a dark SaaS visual style on the public landing/auth pages, with strong blue-violet AI branding.

Main visual direction:

- Dark background
- Glass cards
- Blue/violet glow effects
- Dirassa AI logo colors
- Smooth professional animations
- Modern educational SaaS tone

Important brand colors:

- Blue: `#5B6CF9`
- Violet: `#8B5CF6`
- Interactive blue: `#2D8FFF`
- Dark surface: `#0A0A0F`, `#111118`, `#16161F`

## Authentication

The platform includes:

- Login
- Register
- Password visibility toggle
- Password strength validation
- Email verification using a 6-digit code
- Forgot-password flow using a 6-digit reset code

### Email Verification

After registration, the user receives a 6-digit email verification code.

The email is sent through Gmail SMTP and uses a custom HTML template:

- Branded Dirassa AI header
- Embedded logo
- Large verification code
- Expiration message

Important fix already done:

- The verification mail no longer queues silently without a worker.
- `VerificationCodeMail` sends synchronously.
- Gmail SMTP was tested and works.

### Forgot Password

The default Laravel reset-link flow was replaced with a code-based flow:

1. User visits `/forgot-password`.
2. User enters email.
3. A 6-digit reset code is sent to their inbox.
4. User enters the code on the same page.
5. If valid, the UI advances to create a new password.
6. After success, the user is redirected to login.

The forgot-password page includes:

- `GridScan` animated background
- Three-step UI
- Language support
- Embedded-logo password reset email

Related files:

- `resources/js/Pages/Auth/ForgotPassword.jsx`
- `resources/js/Components/GridScan.jsx`
- `app/Mail/PasswordResetCodeMail.php`
- `resources/views/emails/password_reset_code.blade.php`
- `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- `app/Http/Controllers/Auth/NewPasswordController.php`

## Roles and Permissions

The project uses `spatie/laravel-permission`.

Installed package:

```bash
composer require spatie/laravel-permission
```

Published config and migrations:

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

Roles:

- Admin
- Student
- Teacher
- Parent

Admin has all permissions.

Other users have scoped permissions for their needs.

Important implementation details:

- `User` model uses `HasFactory`, `HasRoles`, and `Notifiable`.
- New registered users automatically receive the `student` role.
- Routes are protected with permission middleware.
- Sidebar items are hidden if the user does not have permission.
- Roles and permissions are shared to React through Inertia props.

Key files:

- `app/Models/User.php`
- `database/seeders/PermissionSeeder.php`
- `database/seeders/RoleSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `bootstrap/app.php`
- `routes/web.php`
- `resources/js/Components/Layout/Sidebar.jsx`

Useful commands:

```bash
php artisan optimize:clear
php artisan migrate
php artisan db:seed
php artisan permission:cache-reset
```

## Multilingual System

The platform supports:

- French
- Arabic
- English

Language switching works for guests and authenticated users.

Guest users:

- Locale is saved in session.

Authenticated users:

- Locale is saved in `users.preferred_language`.

Arabic support:

- Arabic text is displayed.
- `dir="rtl"` is applied when Arabic is selected.

Important files:

- `app/Http/Controllers/LanguageController.php`
- `app/Http/Middleware/SetLocale.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/Components/LanguageSwitcher.jsx`
- `resources/js/Hooks/useI18n.js`
- `resources/views/app.blade.php`

The landing page now uses locale dictionaries instead of hardcoded English text.

Translated landing sections include:

- Navbar
- Hero
- Statistics
- How it works
- AI process / NeuralMap
- Feature cards
- Testimonials
- Pricing cards
- CTA
- Footer

## Landing Page

The public landing page is the main marketing page.

Route:

```text
/
```

Main file:

```text
resources/js/Pages/Landing/Index.jsx
```

Sections:

- Navigation
- Hero video section
- Statistics
- Logo/school marquee
- How it works
- AI architecture / NeuralMap
- Features
- Student testimonials
- Pricing
- CTA
- Footer

### AI Process Section

The NeuralMap section uses animated nodes around an AI engine core.

Labels are translated in French, Arabic, and English.

Arabic examples:

- `محرك الذكاء الاصطناعي`
- `المعالج الأساسي`
- `مسح الصور`
- `معالجة OCR`
- `تدريب تكيفي`
- `تحليل المفاهيم`
- `ملخصات ذكية`
- `تخطيط دراسي شخصي`

### Testimonials

The testimonial cards use real avatar images.

Assignments:

- Salma / سلمى uses the female photo.
- Anas / أنس uses a male photo.
- Omar / عمر uses a male photo.

Image paths:

- `public/images/testimonials/salma.png`
- `public/images/testimonials/anas.png`
- `public/images/testimonials/omar.png`

The testimonial cards have equal internal layout:

- Quote at the top
- Avatar/name/school row pinned to the bottom
- Avatar rows aligned across all cards

### Footer Language Selector

The footer has a professional language selector pill.

It uses:

- Clean rounded border
- No unnecessary icon in the footer version
- Language name plus chevron
- Subtle hover styling using Dirassa colors

## Billing and Payment

The project has a local subscription/payment flow.

Plans:

- Free
- Pro
- Premium

Landing pricing cards are clickable.

Flow:

1. Free plan sends user to register/dashboard.
2. Paid plan sends user to register with intended plan or checkout if logged in.
3. After email verification, user is redirected to checkout.
4. Payment form activates subscription.
5. Subscription data is saved on the user.
6. Payment record is created.

Important files:

- `config/subscriptions.php`
- `app/Http/Controllers/BillingController.php`
- `app/Models/Payment.php`
- `resources/js/Pages/Billing/Index.jsx`
- `resources/js/Pages/Billing/Checkout.jsx`

Database additions:

- `subscription_plan`
- `subscription_status`
- `subscription_expires_at`
- `payments` table

## Email System

Mail is configured with Gmail SMTP.

Used for:

- Email verification code
- Password reset code

Important `.env` mail values:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="Dirassa AI"
```

Important note:

- Local `APP_URL=http://localhost` is not public for email clients.
- Logo images in emails are embedded directly, so they display correctly in inboxes.

## Database

Current database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dirassaai
DB_USERNAME=root
DB_PASSWORD=
```

The project was switched from SQLite to MySQL.

## AI Integrations

The project includes AI service work.

Current AI setup was adjusted toward Mistral/OpenAI-compatible API behavior.

Known AI service-related work:

- Google AI key flow was debugged.
- YouTube service was improved.
- BluesMind/Mistral-style service got fallback model handling.
- SVT exam PDF exercise generation was previously implemented with `SvtExamService`.

Important files may include:

- `app/Services/BluesMindService.php`
- `app/Services/GoogleAiService.php`
- `app/Services/YouTubeService.php`
- `app/Services/SvtExamService.php`
- `config/services.php`

## Existing App Pages

Authenticated app area includes:

- Dashboard
- Courses
- Course detail
- Exercises
- Homework / AI help
- Exams
- Leaderboard
- Notifications
- Settings
- Profile
- Billing

Some pages are already present but not all final product specs are fully implemented yet. Continue building step-by-step.

## Run Project

Recommended command:

```powershell
composer run dev
```

This starts:

- Laravel server
- Queue worker
- Vite dev server

Manual alternative:

```powershell
npx concurrently "php artisan serve" "php artisan queue:listen --tries=1 --timeout=0" "npm run dev"
```

Open:

```text
http://127.0.0.1:8000
```

Important Windows note:

- `php artisan pail` was removed from `composer run dev`.
- Laravel Pail requires `pcntl`, which is not available on Windows.

## Useful Commands

```powershell
php artisan optimize:clear
php artisan migrate
php artisan db:seed
php artisan permission:cache-reset
php artisan route:list
npm run build
composer run dev
```

## Test Users

```text
Admin: admin@dirassa.ma
Student: student@dirassa.ma
Password: password
```

## Important Current Quality Notes

Already verified multiple times:

- PHP syntax checks passed.
- React/Vite production builds passed.
- Linter checks passed on edited files.

Known npm note:

- Installing `face-api.js` reported npm audit vulnerabilities from dependencies.
- The frontend still builds successfully.

## Development Guidelines for Future AI Agents

When continuing this project:

1. Keep UI professional and consistent with Dirassa AI branding.
2. Do not hardcode visible UI strings if they should change by language.
3. Use the language system and `useI18n()` for user-facing text.
4. Use Arabic RTL properly when Arabic is selected.
5. Protect backend routes with permissions when adding new pages.
6. Hide sidebar/menu items if the user lacks permission.
7. Keep authentication and payment flows secure.
8. Do not expose API keys in frontend code.
9. Run `npm run build` after frontend changes.
10. Run PHP syntax checks after backend changes.

## Next Recommended Features

Continue implementing the full BAC preparation system:

- Onboarding wizard
- Study plan generation
- Exercise anti-cheat
- Exercise scoring
- PDF correction downloads
- AI tools page
- Full dashboard analytics
- Course progress tracking
- Exams PDF viewer
- Notifications system
- Full translation for every authenticated page

"# DIRASATI-sas" 
"# Dirassa_ai" 
