<?php
require 'db.php';

if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') === 'client') {
    header('Location: ' . BASE_URL . '/client');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Инструкция инженера — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5 guide-content">
    <div class="mb-4">
        <h6 class="fw-semibold mb-1" style="color: #407dd8;">База знаний и регламент работы</h6>
        <h3 class="fw-bold mb-0" style="color: #0f172a;">Инструкция специалиста по работе с заявками и монтажу</h3>
    </div>

    <!-- Блок 1: Как пользоваться системой заявок -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0" style="color: #407dd8;">1. Порядок работы с заявками в системе</h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-2" style="color: #0f172a;">Раздел «Необработанные»</div>
                        <p class="small text-muted mb-0" style="line-height: 1.6;">
                            Сюда попадают все новые заявки от абонентов (отмечены синей полосой слева). Перед выездом свяжитесь с клиентом, согласуйте время и переведите статус в «В работе». Если клиент отменил заявку сам, наведите на статус «Отменена» и нажмите «Подтвердить».
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-2" style="color: #0f172a;">Раздел «Обработанные»</div>
                        <p class="small text-muted mb-0" style="line-height: 1.6;">
                            Содержит заявки в работе и завершённые вами подключения. После успешного запуска интернета в квартире переведите статус в «Подключено». Если подключение невозможно по техническим причинам — выберите статус «Отменена».
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-2" style="color: #0f172a;">Подтверждённые и Журнал</div>
                        <p class="small text-muted mb-0" style="line-height: 1.6;">
                            Подтверждённые отмены клиентов переносятся в раздел «Подтверждённые». Каждое изменение статуса автоматически фиксируется в «Журнале изменений» с указанием вашего имени и точного времени.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Блок 2: Что разрешено и что запрещено -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 d-flex">
            <div class="card w-100">
                <div class="card-header">
                    <h5 class="mb-0" style="color: #15803d;">2. Что разрешено и обязательно</h5>
                </div>
                <div class="card-body p-4">
                    <ul class="mb-0 text-muted" style="line-height: 1.8; padding-left: 1.2rem;">
                        <li>Менять статус заявки строго по факту выполнения этапа работ в реальном времени.</li>
                        <li>Использовать кнопку быстрого копирования адреса и открывать карточку заявки по клику на ФИО клиента для просмотра комментариев.</li>
                        <li>Проверять совместимость роутера абонента с выбранной скоростью тарифа (до 100 Мбит/с или гигабитный порт для тарифов 300–500 Мбит/с).</li>
                        <li>Возвращать в статус «В работе» заявку, ошибочно закрытую самим инженером.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-6 d-flex">
            <div class="card w-100">
                <div class="card-header">
                    <h5 class="mb-0" style="color: #b91c1c;">3. Что строго запрещено</h5>
                </div>
                <div class="card-body p-4">
                    <ul class="mb-0 text-muted" style="line-height: 1.8; padding-left: 1.2rem;">
                        <li>Изменять адрес подключения, выбранный тариф, дату или контактные данные, указанные клиентом при оформлении заявки.</li>
                        <li>Брать в работу заявку, которую клиент отменил самостоятельно (такую заявку можно только подтвердить).</li>
                        <li>Ставить статус «Подключено» до фактической проверки скорости интернета на устройстве абонента.</li>
                        <li>Передавать свой логин и пароль от рабочей панели третьим лицам.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <!-- Блок 3: Полный пошаговый гайд по монтажу и подключению интернета -->
    • <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0" style="color: #407dd8;">4. Технический регламент подключения интернета (6 этапов)</h5>
            <span class="badge bg-primary">Стандарт монтажа</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-1" style="color: #407dd8;">Этап 1. Подготовка и звонок абоненту</div>
                        <div class="small text-muted guide-text" style="line-height: 1.6;">
                            За 30–60 минут до визита позвоните клиенту, уточните доступ к слаботочному щитку на этаже и наличие домофона. Возьмите кабель UTP Cat 5e (для 100 Мбит/с) или Cat 5e/6 (4 пары для 300–500 Мбит/с), коннекторы RJ-45, кримпер и кабельный тестер.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-1" style="color: #407dd8;">Этап 2. Коммутация в этажном щитке</div>
                        <div class="small text-muted" style="line-height: 1.6;">
                            Найдите свободный порт на домовом коммутаторе доступа «ТелекомСеть», промаркируйте кабель биркой с номером квартиры и заявки. Убедитесь в наличии линка на порту коммутатора.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-1" style="color: #407dd8;">Этап 3. Прокладка кабеля и обжим RJ-45</div>
                        <div class="small text-muted" style="line-height: 1.6;">
                            Аккуратно заведите кабель в квартиру через существующий кабель-канал или технологическое отверстие. Оставьте технологический запас 1,5–2 метра. Обожмите коннектор RJ-45 строго по стандарту T568B (бело-оранжевый, оранжевый, бело-зелёный, синий, бело-синий, зелёный, бело-коричневый, коричневый) и прозвоните линию тестером.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-1" style="color: #407dd8;">Этап 4. Подключение и настройка роутера</div>
                        <div class="small text-muted" style="line-height: 1.6;">
                            Подключите кабель в порт WAN (Internet) роутера абонента. Настройте получение IP-адреса (DHCP / PPPoE согласно договору), задайте имя Wi-Fi сети (желательно диапазон 5 ГГц для тарифов от 300 Мбит/с) и надёжный пароль.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-1" style="color: #407dd8;">Этап 5. Замер скорости и проверка стабильности</div>
                        <div class="small text-muted" style="line-height: 1.6;">
                            Проверьте скорость входящего и исходящего соединения на устройстве абонента: фактическая скорость должна соответствовать выбранному тарифу (100, 300 или 500 Мбит/с), потери пакетов (ping) должны отсутствовать.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                        <div class="fw-bold mb-1" style="color: #407dd8;">Этап 6. Сдача работ и закрытие заявки</div>
                        <div class="small text-muted" style="line-height: 1.6;">
                            Передайте клиенту памятку с параметрами Wi-Fi и телефоном техподдержки. Сразу после выхода из квартиры откройте панель «ТелекомСеть» и переведите заявку в статус «Подключено».
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
