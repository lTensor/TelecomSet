<?php
require 'db.php';

if (isset($_SESSION['id_employee']) && ($_SESSION['role'] ?? '') !== 'client') {
    header('Location: ' . BASE_URL . '/engineer/requests');
    exit;
}

$tariffs = $pdo->query("SELECT * FROM tariffs WHERE id_tariff IN (1, 2, 3) ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Главная — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<?php require 'menu.php'; ?>

<!-- ЭКРАН 1: Главный экран, тарифы и нижний баннер -->
<section id="tariffs" class="screen-section screen-section-hero">
    <div class="container flex-grow-1 d-flex flex-column">
        <!-- 1. Открытый Hero-блок и голубая плашка компании справа -->
        <div class="row align-items-center py-3 mb-3">
            <div class="col-lg-8">
            <h1 class="fw-bold mb-3" style="color: #000000; font-size: clamp(1.5rem, 2.6vw, 2.15rem); line-height: 1.2; white-space: nowrap;">
                <span style="color: #407dd8;">ТелекомСеть</span> — интернет нового поколения
            </h1>
                <p class="mb-0" style="color: #475569; font-size: 1.05rem; line-height: 1.65; margin-left: 20px;">
                    Мы объединили надёжность проверенных технологий и свежесть современного подхода. 
                    Как и крупнейшие игроки рынка, мы строим собственную высокоскоростную инфраструктуру 
                    и обеспечиваем бесперебойную связь в каждом доме. Но при этом мы остаёмся гибкими, 
                    быстрыми и по-настоящему близкими к своим клиентам.
                </p>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0 d-flex justify-content-lg-end">
                <div class="d-flex align-items-center px-4 py-3" style="background-color: #eaf2fd; border: 1.5px solid #407dd8; border-radius: 12px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold text-white" 
                         style="width: 54px; height: 54px; background-color: #407dd8; font-size: 1.2rem; flex-shrink: 0;">
                        ТС
                    </div>
                    <div>
                        <div class="fw-bold" style="color: #0f172a;">ООО «ТелекомСеть»</div>
                        <div class="small" style="color: #475569;">Оптоволоконная сеть • Поддержка 24/7</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Расширенная по горизонтали на 30px информационная панель преимуществ -->
                <!-- 2. Информационная панель преимуществ -->
        <div class="ref-filter-bar mb-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-10">
                    <div class="d-flex flex-wrap align-items-center gap-4">
                        <div class="d-flex align-items-center">
                            <span class="me-2 fw-bold" style="color: #407dd8; font-size: 1.1rem;">✓</span>
                            <span class="small fw-medium" style="color: #1e293b;">Оптоволокно до 500 Мбит/с</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-2 fw-bold" style="color: #407dd8; font-size: 1.1rem;">✓</span>
                            <span class="small fw-medium" style="color: #1e293b;">Бесплатный выезд инженера</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-2 fw-bold" style="color: #407dd8; font-size: 1.1rem;">✓</span>
                            <span class="small fw-medium" style="color: #1e293b;">Подключение за 1 день</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-2 fw-bold" style="color: #407dd8; font-size: 1.1rem;">✓</span>
                            <span class="small fw-medium" style="color: #1e293b;">Техподдержка 24/7</span>
                        </div>
                    </div>
                </div>
                <?php if (isset($_SESSION['id_employee'])): ?>
                    <div class="col-lg-2 text-lg-end">
                        <a href="client_requests.php" class="btn btn-sm btn-outline-primary fw-semibold">Мои заявки →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

             <!-- Отцентрированный синий подзаголовок перед тарифами -->
        <div id="tariffs" class="text-center mb-3" style="scroll-margin-top: 90px;">
            <h5 class="fw-bold mb-0" style="color: #407dd8;">Доступно 3 тарифа</h5>
        </div>

        <!-- 3. Три карточки тарифов -->
        <div class="row g-4 mb-4">
            <?php foreach ($tariffs as $index => $t): ?>
                <div class="col-md-4 d-flex">
                    <div class="ref-tariff-card w-100 d-flex flex-column justify-content-between tariff-delay-<?= $index + 1 ?>" style="height: 310px; min-height: 620px; padding: 28px;">
                        <div>
                            <div class="ref-card-num">0<?= $index + 1 ?></div>
                            
                            <h4 class="fw-bold mb-2" style="color: #0f172a;">
                                <?= htmlspecialchars($t['title']) ?>
                            </h4>

                            <div class="mb-3">
                                <span class="fw-bold" style="font-size: 2.35rem; color: #0f172a; line-height: 1;">
                                    <?= $t['speed'] ?>
                                </span>
                                <span class="text-muted fs-6">Мбит/с</span>
                                <span class="mx-2 text-muted">•</span>
                                <span class="fw-bold fs-5" style="color: #407dd8;">
                                    <?= number_format($t['price'], 0, '', ' ') ?> ₽/мес
                                </span>
                            </div>

                            <p class="text-muted mb-4 small" style="line-height: 1.6; font-size: 0.95rem;">
                                <?= htmlspecialchars($t['description']) ?>
                            </p>
                        </div>

                        <a href="<?= BASE_URL ?>/client/order?tariff=<?= $t['id_tariff'] ?>" class="btn btn-primary w-100 py-2">
                            Оформить подключение
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 4. Горизонтальный голубой CTA-баннер -->
        <div class="ref-cta-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <a href="<?= BASE_URL ?>/client/order" class="ref-cta-tag text-decoration-none">[ БЫСТРАЯ ЗАЯВКА ]</a>
                    <h4 class="fw-bold mb-1" style="color: #0f172a;">Не знаете, какой тариф подойдёт для вашего дома?</h4>
                    <p class="mb-0 text-muted small">
                        Оставьте заявку онлайн — специалист свяжется с вами за 15 минут и подберёт оптимальную скорость.
                    </p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="<?= BASE_URL ?>/client/order" class="btn btn-primary px-4 py-2">Оставить заявку</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ЭКРАН 2: Секция «От заявки до интернета в квартире — 5 этапов» -->
<section id="how-it-works" class="screen-section screen-section-full bg-white">
    <div class="container">
        <div class="mb-4">
            <h6 class="fw-semibold mb-2" style="color: #407dd8;">Как проходит подключение</h6>
            <h2 class="fw-bold mb-2" style="font-size: 2.15rem; color: #0f172a; letter-spacing: -0.4px;">
                От заявки до интернета в квартире — <span class="heading-accent">5 этапов</span>
            </h2>
            <p class="text-muted mb-0" style="max-width: 720px; font-size: 1.02rem; line-height: 1.6;">
                Работаем с подключением как с последовательным процессом: от заполнения онлайн-формы на сайте до настройки домашнего Wi-Fi и проверки скорости.
            </p>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4 d-flex">
                <div class="card w-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="mb-3">
                            <span class="badge bg-primary">Этап 01</span>
                        </div>
                        <h5 class="fw-bold mb-2" style="color: #0f172a;">Оформление онлайн-заявки</h5>
                        <p class="text-muted small mb-0 flex-grow-1" style="line-height: 1.6;">
                            Вы выбираете подходящий тариф на сайте, указываете адрес подключения, контактный телефон и желаемую дату визита специалиста.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 d-flex">
                <div class="card w-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="mb-3">
                            <span class="badge bg-primary">Этап 02</span>
                        </div>
                        <h5 class="fw-bold mb-2" style="color: #0f172a;">Проверка технической возможности</h5>
                        <p class="text-muted small mb-0 flex-grow-1" style="line-height: 1.6;">
                            Оператор проверяет наличие свободного оптоволоконного порта в распределительном узле вашего дома и закрепляет его за вами.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 d-flex">
                <div class="card w-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="mb-3">
                            <span class="badge bg-primary">Этап 03</span>
                        </div>
                        <h5 class="fw-bold mb-2" style="color: #0f172a;">Согласование времени визита</h5>
                        <p class="text-muted small mb-0 flex-grow-1" style="line-height: 1.6;">
                            Специалист связывается с вами по телефону, уточняет удобное двухчасовое окно приезда и назначает выездного монтажника.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 d-flex">
                <div class="card w-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="mb-3">
                            <span class="badge bg-primary">Этап 04</span>
                        </div>
                        <h5 class="fw-bold mb-2" style="color: #0f172a;">Прокладка кабеля и монтаж</h5>
                        <p class="text-muted small mb-0 flex-grow-1" style="line-height: 1.6;">
                            Инженер аккуратно заводит оптоволоконную линию от этажного щитка в квартиру и обжимает коннектор в удобном для вас месте.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 d-flex">
                <div class="card w-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="mb-3">
                            <span class="badge bg-primary">Этап 05</span>
                        </div>
                        <h5 class="fw-bold mb-2" style="color: #0f172a;">Настройка Wi-Fi и запуск сети</h5>
                        <p class="text-muted small mb-0 flex-grow-1" style="line-height: 1.6;">
                            Монтажник настраивает роутер, проверяет фактическую скорость соединения по тарифу, а статус заявки в кабинете меняется на «Подключено».
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div class="stage-flow-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <a href="<?= BASE_URL ?>/client/order" class="stage-flow-link">Онлайн-заявка</a>
                <span class="stage-flow-arrow">→</span>
                <span class="stage-flow-item">Проверка дома</span>
                <span class="stage-flow-arrow">→</span>
                <span class="stage-flow-item">Согласование времени</span>
                <span class="stage-flow-arrow">→</span>
                <span class="stage-flow-item">Прокладка кабеля</span>
                <span class="stage-flow-arrow">→</span>
                <span class="stage-flow-item">Настройка Wi-Fi и старт</span>
            </div>
            <a href="<?= BASE_URL ?>/client/order" class="btn btn-primary btn-sm px-3">Оформить сейчас ↗</a>
        </div>

        <!-- Часто задаваемые вопросы (внутри этого же экрана без разделителя) -->
        <div class="d-flex flex-wrap justify-content-between align-items-end mt-5 pt-3 mb-4">
            <div>
                <h6 class="fw-semibold mb-2" style="color: #407dd8;">Вопрос — ответ</h6>
                <h2 class="fw-bold mb-0" style="font-size: 2.15rem; color: #0f172a; letter-spacing: -0.4px;">
                    Часто задаваемые <span class="heading-accent">вопросы</span>
                </h2>
            </div>
            <a href="#contacts" class="faq-ask-link">
                <span>Не нашли свой вопрос? Свяжитесь с нами</span>
                <span class="faq-arrow">↘</span>
            </a>
        </div>

        <div class="faq-list">
            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span class="faq-num">01</span>
                    <span class="faq-title-text">Сколько стоит выезд монтажника и прокладка кабеля в квартиру?</span>
                    <span class="faq-arrow">▾</span>
                </button>
                <div class="faq-answer">
                    Выезд специалиста, заведение оптоволоконного кабеля от этажного щитка в квартиру и первичная настройка подключения выполняются полностью бесплатно при подключении любого тарифного плана.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span class="faq-num">02</span>
                    <span class="faq-title-text">Как быстро после отправки заявки подключат интернет?</span>
                    <span class="faq-arrow">▾</span>
                </button>
                <div class="faq-answer">
                    Оператор связывается с вами в течение 15 минут после оформления заявки. Стандартное подключение занимает 1 день — инженер приедет в выбранную вами дату и удобное двухчасовое окно.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span class="faq-num">03</span>
                    <span class="faq-title-text">Можно ли использовать собственный Wi-Fi роутер при подключении?</span>
                    <span class="faq-arrow">▾</span>
                </button>
                <div class="faq-answer">
                    Да, вы можете использовать свой двухдиапазонный роутер — монтажник бесплатно настроит его во время визита. Если подходящего устройства нет, мы предоставим современный гигабитный роутер.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span class="faq-num">04</span>
                    <span class="faq-title-text">Где и как я смогу отслеживать статус моей заявки?</span>
                    <span class="faq-arrow">▾</span>
                </button>
                <div class="faq-answer">
                    Сразу после отправки заявки она появляется в вашем личном кабинете в разделе «Мои заявки» (перейти туда можно по клику на ваше имя в шапке сайта). Статусы «Новая», «В работе» и «Подключено» обновляются в реальном времени.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span class="faq-num">05</span>
                    <span class="faq-title-text">Смогу ли я в будущем перейти на другой тариф без выезда мастера?</span>
                    <span class="faq-arrow">▾</span>
                </button>
                <div class="faq-answer">
                    Да, переключение между тарифами «Эконом», «Комфорт» и «Престиж» происходит дистанционно на уровне оборудования провайдера — повторный визит монтажника и перепрокладка кабеля не требуются.
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ЭКРАН 3: Полноэкранный финальный экран и контакты -->
<footer id="contacts" class="screen-section-footer bg-light">
    <div class="container flex-grow-1 d-flex flex-column justify-content-center">
        <!-- Заголовок третьего экрана в едином стиле сайта -->
        <div class="row align-items-end mb-4">
            <div class="col-lg-8">
                <h6 class="fw-semibold mb-2" style="color: #407dd8;">Служба заботы и подключение</h6>
                <h2 class="fw-bold mb-2" style="font-size: 2.25rem; color: #0f172a; letter-spacing: -0.4px;">
                    <span class="heading-accent">Всегда на связи</span> — подключим ваш дом за 1 день
                </h2>

                <p class="text-muted mb-0" style="max-width: 680px; font-size: 1.02rem; line-height: 1.6;">
                    Оставьте заявку онлайн в любое время суток или свяжитесь с нашими специалистами — поможем подобрать оптимальный тариф и ответим на технические вопросы.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="<?= BASE_URL ?>/client/order" class="btn btn-primary px-4 py-2 fw-semibold">Оформить заявку онлайн ↗</a>
            </div>
        </div>

        <!-- Три информационные карточки связи перед основной плашкой футера -->
        <div class="row g-4 mb-5">
            <div class="col-md-4 d-flex">
                <div class="card w-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="ref-card-num">01 • ТЕЛЕФОН</div>
                            <h5 class="fw-bold mb-2" style="color: #0f172a;">Круглосуточная горячая линия</h5>
                            <p class="text-muted small mb-3" style="line-height: 1.6;">
                                Бесплатные звонки по России для консультаций по тарифам, проверке адреса и статусу подключения.
                            </p>
                        </div>
                        <a href="tel:88005553535" class="fw-bold fs-5 text-decoration-none" style="color: #407dd8;">8 (800) 555-35-35</a>
                    </div>
                </div>
            </div>

                <!-- Карточка 02: Почта -->
                <div class="col-md-4 d-flex">
                    <div class="ref-tariff-card w-100 d-flex flex-column justify-content-between" style="min-height: 220px; background-color: #eaf2fd; border-color: #407dd8;">
                        <div>
                            <div class="ref-card-num">02 • ПОЧТА</div>
                            <h5 class="fw-bold mb-2">Техническая поддержка 24/7</h5>
                            <p class="text-muted small mb-0" style="line-height: 1.6;">
                                Оперативная помощь по настройке роутера, смене тарифного плана и обслуживанию линии связи.
                            </p>
                        </div>
                        <div class="pt-4">
                            <a href="mailto:support@telecomset.ru" class="fw-bold text-decoration-none fs-5" style="color: #407dd8;">
                                support@telecomset.ru
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Карточка 03: Личный кабинет -->
                <div class="col-md-4 d-flex">
                    <div class="ref-tariff-card w-100 d-flex flex-column justify-content-between" style="min-height: 220px;">
                        <div>
                            <div class="ref-card-num">03 • КАБИНЕТ</div>
                            <h5 class="fw-bold mb-2">Личный кабинет абонента</h5>
                            <p class="text-muted small mb-0" style="line-height: 1.6;">
                                Создавайте заявки за минуту и отслеживайте этапы работы выездного инженера в реальном времени.
                            </p>
                        </div>
                        <div class="pt-4">
                            <a href="<?= BASE_URL ?>/client/requests" class="fw-bold text-decoration-none" style="color: #407dd8;">
                                Войти в личный кабинет →
                            </a>
                        </div>
                    </div>
                </div>

        </div>

        <!-- Основная реквизитно-информационная плашка подвала -->
        <div class="ref-footer-label">ИНФОРМАЦИЯ О СЕРВИСЕ И ПОДКЛЮЧЕНИИ</div>
        <div class="ref-footer-card">
            <div class="row">
                <div class="col-md-4 pe-md-4">
                    <div class="ref-footer-title">Провайдер</div>
                    <div class="ref-footer-val fw-semibold">«ТелекомСеть» — домашний интернет</div>
                    <div class="ref-footer-title">Технология связи</div>
                    <div class="ref-footer-val">Оптоволоконная сеть (FTTB / GPON)</div>
                    <div class="ref-footer-title">Онлайн-сервис</div>
                    <div class="ref-footer-val">Приём и отслеживание заявок на подключение</div>
                </div>
                <div class="col-md-4 px-md-4 ref-footer-col-border">
                    <div class="ref-footer-title">Срок подключения</div>
                    <div class="ref-footer-val">В течение 24 часов после подтверждения заявки</div>
                    <div class="ref-footer-title">Выезд специалиста</div>
                    <div class="ref-footer-val">Бесплатный монтаж кабеля и настройка роутера</div>
                    <div class="ref-footer-title">Режим работы инженеров</div>
                    <div class="ref-footer-val">Ежедневно с 09:00 до 21:00 без выходных</div>
                </div>
                <div class="col-md-4 ps-md-4 ref-footer-col-border">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="ref-footer-title">Горячая линия</div>
                            <div class="ref-footer-val">
                                <a href="tel:88005553535" class="text-decoration-none fw-semibold" style="color: #407dd8;">8 (800) 555-35-35</a>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="ref-footer-title">Поддержка</div>
                            <div class="ref-footer-val">
                                <a href="mailto:support@telecomset.ru" class="text-decoration-none" style="color: #407dd8;">support@telecomset.ru</a>
                            </div>
                        </div>
                    </div>
                    <div class="ref-footer-title">Консультация и подбор тарифа</div>
                    <div class="ref-footer-val">Круглосуточная помощь по выбору скорости и оборудования</div>
                    <div class="ref-footer-title">Личный кабинет</div>
                    <div class="ref-footer-val">
                        <a href="<?= BASE_URL ?>/client/order" class="text-decoration-none" style="color: #407dd8;">Оформить заявку онлайн →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <div class="d-flex flex-wrap justify-content-center gap-4 small text-muted">
            <span>© 2026 «ТелекомСеть»</span>
            <a href="#tariffs" class="text-muted text-decoration-none">Тарифные планы</a>
            <a href="#how-it-works" class="text-muted text-decoration-none">Этапы подключения</a>
            <a href="<?= BASE_URL ?>/client/order" class="text-muted text-decoration-none">Заявка на подключение</a>
            <a href="<?= BASE_URL ?>/login" class="text-muted text-decoration-none">Вход в личный кабинет</a>
        </div>
    </div>
</footer>

<script>
function toggleFaq(btn) {
    const item = btn.closest('.faq-item');
    item.classList.toggle('open');
}

// Автоматическая анимация появления всех карточек и блоков снизу по очереди при прокрутке
document.addEventListener('DOMContentLoaded', () => {
    const blocks = document.querySelectorAll('.ref-cta-banner, #how-it-works .card, .stage-flow-bar, .faq-item, #contacts .card, .ref-footer-card');
    blocks.forEach((el, index) => {
        el.classList.add('scroll-reveal');
        el.style.animationDelay = ((index % 3) * 0.16) + 's';
    });

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    blocks.forEach(el => observer.observe(el));
});
</script>

</body>
</html>
