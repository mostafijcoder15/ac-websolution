# AC Web Solution

A modern, scalable web application built with **Laravel 12, Vue.js 3, Inertia.js, and Tailwind CSS**. This project follows modern web development practices with a focus on clean code, maintainability, performance, and user-friendly interfaces.

## 🚀 Technology Stack

| Technology | Description |
|---|---|
| PHP 8.2+ | Backend programming language |
| Laravel 12 | Backend framework |
| Vue.js 3 | Frontend framework |
| Inertia.js | Server-side driven SPA architecture |
| Tailwind CSS | Utility-first CSS framework |
| MySQL | Relational database |
| Vite | Frontend build tool |

## ✨ Key Highlights

- Modern Laravel application architecture.
- Reactive frontend using Vue.js 3.
- Seamless frontend and backend integration with Inertia.js.
- Responsive UI with Tailwind CSS.
- Database management using MySQL.
- Maintainable and reusable code structure.
- Modern asset compilation using Vite.

## 📋 Requirements

Before installing the project, make sure you have:

- PHP 8.2 or higher
- Composer
- Node.js and npm
- MySQL
- Git

## ⚙️ Installation

### 1. Clone the Repository

```bash
git clone https://github.com/mostafijcoder15/ac-websolution.git

cd ac-websolution
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 4. Configure Database

Update your `.env` file with your MySQL database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ac_websolution
DB_USERNAME=root
DB_PASSWORD=
```

Create the database before running migrations.

### 5. Run Database Migrations

```bash
php artisan migrate
```

### 6. Install Frontend Dependencies

```bash
npm install
```

### 7. Start the Development Server

```bash
npm run dev
```

In another terminal:

```bash
php artisan serve
```

Visit:

```text
http://127.0.0.1:8000
```

## 🏗️ Build for Production

Compile frontend assets for production:

```bash
npm run build
```

## 📸 Screenshots

Add application screenshots here to showcase the user interface and project functionality.

<!-- Example:
![Dashboard](screenshots/dashboard.png)
-->

## 👨‍💻 Author

**Md. Mostafijur Rahman**

Senior Software Engineer | Full Stack Developer

- GitHub: [@mostafijcoder15](https://github.com/mostafijcoder15)
- LinkedIn: [LinkedIn Profile](YOUR_LINKEDIN_URL)

## 📄 License

This project is available for learning and portfolio demonstration. Please contact the author before using or redistributing it commercially.
