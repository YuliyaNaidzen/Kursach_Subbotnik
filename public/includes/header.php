<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(180deg, #1a1a1a 0%, #2d2d2d 100%);">
    <div class="container">
        <a class="navbar-brand" href="index.php">Субботники и мероприятия</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Главная</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="events.php">Мероприятия</a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isOrganizer()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="create_event.php">Создать мероприятие</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">Профиль</a>
                    </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if (isLoggedIn()): ?>
                    <?php $current_user = getCurrentUser(); ?>
                    <li class="nav-item">
                        <span class="navbar-text me-3">Привет, <?php echo htmlspecialchars($current_user['full_name'] ?? 'Пользователь'); ?>!</span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Выход</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Вход</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Регистрация</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

