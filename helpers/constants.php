<?php
/** Справочники портала: услуги, статусы, поля заявления. */

const SERVICE_SLUGS = [
    'passport_change_loss',
    'child_registration',
    'temporary_registration',
    'permanent_registration',
];

const SERVICE_LABELS = [
    'passport_change_loss'   => 'Смена / утеря паспорта РФ',
    'child_registration'     => 'Регистрация ребенка',
    'temporary_registration' => 'Регистрация по месту пребывания',
    'permanent_registration' => 'Регистрация по месту жительства',
];

const APPLICATION_STATUSES = ['new', 'in_review', 'approved', 'ready_for_pickup', 'rejected'];

const STATUS_META = [
    'new' => [
        'label' => 'Принята',
        'description' => 'Заявление зарегистрировано в системе и ожидает назначения инспектора',
    ],
    'in_review' => [
        'label' => 'На рассмотрении',
        'description' => 'Инспектор миграционного пункта проверяет поданные сведения и документы',
    ],
    'approved' => [
        'label' => 'Одобрена',
        'description' => 'Решение принято, документы переданы на оформление',
    ],
    'ready_for_pickup' => [
        'label' => 'Готово к выдаче',
        'description' => 'Документы оформлены. Обратитесь в окно выдачи миграционного пункта с оригиналом паспорта',
    ],
    'rejected' => [
        'label' => 'Отклонена',
        'description' => 'Требуется исправление сведений или повторная подача документов',
    ],
];

/**
 * Дополнительные поля заявления по услугам: ключ => [подпись, тип, подсказка/варианты].
 * Ключи уникальны между услугами, поэтому форма может содержать все блоки сразу.
 */
const SERVICE_FIELDS = [
    'passport_change_loss' => [
        'reason'                => ['Причина обращения', 'select', ['Достижение возраста 20 лет', 'Достижение возраста 45 лет', 'Смена ФИО или данных', 'Утеря паспорта', 'Порча паспорта']],
        'previousPassportSeries' => ['Серия прежнего паспорта', 'text', '4512'],
        'previousPassportNumber' => ['Номер прежнего паспорта', 'text', '112233'],
        'lossCircumstances'     => ['Обстоятельства утери / замены', 'textarea', 'Когда и при каких обстоятельствах'],
    ],
    'child_registration' => [
        'childFullName'          => ['ФИО ребенка', 'text', 'Смирнов Артем Игоревич'],
        'childBirthDate'         => ['Дата рождения ребенка', 'date', ''],
        'birthCertificateNumber' => ['Номер свидетельства о рождении', 'text', 'IV-МЮ № 648219'],
        'parentPassport'         => ['Паспорт законного представителя', 'text', '4518 334102'],
        'registrationAddress'    => ['Адрес регистрации ребенка', 'text', 'г. Москва, ул. …'],
    ],
    'temporary_registration' => [
        'stayAddress'   => ['Адрес места пребывания', 'text', 'г. Москва, ул. …'],
        'stayDuration'  => ['Срок пребывания', 'text', '12 месяцев'],
        'ownerFullName' => ['ФИО собственника / принимающей стороны', 'text', 'Орлова Наталья Петровна'],
        'purpose'       => ['Цель пребывания', 'select', ['Работа / командировка', 'Обучение', 'Лечение', 'Частная поездка']],
    ],
    'permanent_registration' => [
        'newAddress'           => ['Новый адрес места жительства', 'text', 'г. Москва, ул. …'],
        'previousAddress'      => ['Прежний адрес регистрации', 'text', 'г. Москва, ул. …'],
        'ownershipBasis'       => ['Основание для вселения', 'select', ['Собственность', 'Договор социального найма', 'Согласие собственника', 'Иное основание']],
        'cadastralOrDocNumber' => ['Номер документа-основания / ЕГРН', 'text', '77:06:0004012:4195'],
    ],
];

/** Подписи ключей details для карточки заявления в админке */
function detail_label(string $key): string
{
    foreach (SERVICE_FIELDS as $fields) {
        if (isset($fields[$key])) {
            return $fields[$key][0];
        }
    }
    return $key;
}
