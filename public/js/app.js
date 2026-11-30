(function () {
    'use strict';

    var API_URL = '/api/train-route';
    var JSON_CONTENT_TYPE = 'application/json';

    // HTTP-статусы ответов бэкенда (совпадают с App\Enums\ResponseCodesEnum и лимитом nginx).
    var HTTP_STATUS = {
        OK: 200,
        UNPROCESSABLE_ENTITY: 422,
        TOO_MANY_REQUESTS: 429,
        SERVICE_UNAVAILABLE: 503,
    };

    var TRAIN_PATTERN = /^[0-9]{1,4}[А-ЯЁ]{0,3}$/;
    var STATION_PATTERN = /^[0-9]{4,8}$/;
    // Латинские двойники кириллических букв (как на бэкенде): 016A -> 016А.
    var LATIN_TO_CYRILLIC = {
        A: 'А', B: 'В', C: 'С', E: 'Е', H: 'Н', K: 'К',
        M: 'М', O: 'О', P: 'Р', T: 'Т', X: 'Х', Y: 'У',
    };

    function normalizeTrain(value) {
        return value.toUpperCase().replace(/[A-Z]/g, function (ch) {
            return LATIN_TO_CYRILLIC[ch] || ch;
        });
    }

    var form = document.getElementById('train-form');
    var submitBtn = document.getElementById('submit-btn');
    var loadingEl = document.getElementById('loading');
    var messageEl = document.getElementById('form-message');
    var resultEl = document.getElementById('result');

    if (!form) {
        return;
    }

    /**
     * Сегодняшняя дата в формате YYYY-MM-DD по локальному времени пользователя.
     * toISOString() не подходит: он в UTC, и ночью по Москве вернул бы вчерашний день.
     */
    function todayIso() {
        var now = new Date();
        var pad = function (n) { return String(n).padStart(2, '0'); };

        return now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
    }

    // Календарь не даёт выбрать прошедшие даты; validate() проверяет это ещё раз,
    // потому что с клавиатуры прошлую дату ввести всё равно можно (форма с novalidate).
    form.elements.date.min = todayIso();

    function fieldValue(name) {
        return form.elements[name].value.trim();
    }

    function validate() {
        var errors = {};

        var train = normalizeTrain(fieldValue('train'));
        var from = fieldValue('from');
        var to = fieldValue('to');
        var dateValue = fieldValue('date');
        var date = parseDate(dateValue);

        if (!train) {
            errors.train = 'Укажите номер поезда.';
        } else if (!TRAIN_PATTERN.test(train)) {
            errors.train = 'Неверный формат номера поезда (например, 016А).';
        }

        if (!from) {
            errors.from = 'Укажите станцию отправления.';
        } else if (!STATION_PATTERN.test(from)) {
            errors.from = 'Код станции отправления должен содержать от 4 до 8 цифр.';
        }

        if (!to) {
            errors.to = 'Укажите станцию прибытия.';
        } else if (!STATION_PATTERN.test(to)) {
            errors.to = 'Код станции прибытия должен содержать от 4 до 8 цифр.';
        }

        if (from && to && from === to && !errors.from && !errors.to) {
            errors.to = 'Станция прибытия должна отличаться от станции отправления.';
        }

        if (!date) {
            errors.date = 'Укажите дату отправления.';
        } else if (dateValue < todayIso()) {
            // Строки YYYY-MM-DD сравниваются лексикографически так же, как даты.
            errors.date = 'Дата отправления не может быть в прошлом.';
        }

        return {
            errors: errors,
            // Сервис принимает только день и месяц (год не передаётся), поэтому дата раскладывается на два поля.
            payload: { train: train, from: from, to: to, day: date ? date.day : null, month: date ? date.month : null },
        };
    }

    /**
     * Значение input[type=date] всегда в формате YYYY-MM-DD; при неполном или
     * невалидном вводе браузер отдаёт пустую строку.
     */
    function parseDate(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        if (!match) {
            return null;
        }

        var year = Number(match[1]);
        var month = Number(match[2]);
        var day = Number(match[3]);
        var d = new Date(year, month - 1, day);

        if (d.getFullYear() !== year || d.getMonth() !== month - 1 || d.getDate() !== day) {
            return null;
        }

        return { day: day, month: month };
    }

    // Бэкенд сообщает об ошибках даты по полям day/month, а в форме это одно поле date.
    var FIELD_ALIASES = { day: 'date', month: 'date' };

    function clearFieldErrors() {
        form.querySelectorAll('.field-error').forEach(function (el) {
            el.textContent = '';
        });
        form.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });
    }

    function showFieldErrors(errors) {
        clearFieldErrors();

        var firstInvalid = null;

        Object.keys(errors).forEach(function (key) {
            var field = FIELD_ALIASES[key] || key;
            var errorEl = form.querySelector('[data-error-for="' + field + '"]');
            var inputEl = form.elements[field];

            // Если и day, и month невалидны, показываем первое сообщение, а не склейку двух.
            if (errorEl && !errorEl.textContent) {
                errorEl.textContent = errors[key];
            }

            if (inputEl) {
                inputEl.classList.add('is-invalid');
                firstInvalid = firstInvalid || inputEl;
            }
        });

        if (firstInvalid) {
            firstInvalid.focus();
        }
    }

    function showMessage(text, type) {
        messageEl.textContent = text;
        messageEl.className = 'form-message form-message--' + (type || 'error');
        messageEl.hidden = false;
    }

    function hideMessage() {
        messageEl.hidden = true;
        messageEl.textContent = '';
    }

    function el(tag, options) {
        var node = document.createElement(tag);
        options = options || {};

        if (options.className) {
            node.className = options.className;
        }
        if (options.text !== undefined && options.text !== null) {
            node.textContent = options.text;
        }

        return node;
    }

    function renderDescription(description) {
        if (!description) {
            return null;
        }

        var fields = [
            ['Номер поезда', description.number],
            ['Название', description.name],
            ['Отправление', description.from],
            ['Прибытие', description.to],
            ['Дата отправления', description.departure_date],
            ['Дата прибытия', description.arrival_date],
            ['Время в пути', description.travel_time],
            ['Расстояние', description.distance],
            ['Категория', description.category_desc || description.category],
            ['Примечание', description.note],
        ].filter(function (pair) {
            return pair[1] !== null && pair[1] !== undefined && pair[1] !== '';
        });

        if (fields.length === 0) {
            return null;
        }

        var wrapper = el('div', { className: 'train-summary' });
        wrapper.appendChild(el('h2', { className: 'train-summary__title', text: 'Информация о поезде' }));

        var list = el('dl', { className: 'train-summary__list' });
        fields.forEach(function (pair) {
            var row = el('div');
            row.appendChild(el('dt', { text: pair[0] + ':' }));
            row.appendChild(el('dd', { text: ' ' + pair[1] }));
            list.appendChild(row);
        });
        wrapper.appendChild(list);

        return wrapper;
    }

    function renderRouteBlock(route) {
        var block = el('div', { className: 'route-block' });
        block.appendChild(el('h3', { className: 'route-block__title', text: route.name || 'Маршрут' }));

        if (route.from || route.to) {
            block.appendChild(el('p', {
                className: 'route-block__path',
                text: (route.from || '?') + ' → ' + (route.to || '?'),
            }));
        }

        if (!route.stops || route.stops.length === 0) {
            block.appendChild(el('p', { className: 'empty-state', text: 'Остановки не найдены.' }));
            return block;
        }

        var table = el('table', { className: 'stop-table' });
        var thead = el('thead');
        var headRow = el('tr');
        ['Станция', 'Прибытие', 'Отправление', 'Стоянка (мин)'].forEach(function (title) {
            headRow.appendChild(el('th', { text: title }));
        });
        thead.appendChild(headRow);
        table.appendChild(thead);

        var tbody = el('tbody');
        route.stops.forEach(function (stop) {
            var row = el('tr');
            row.appendChild(el('td', { text: stop.stop || '' }));
            row.appendChild(el('td', { text: stop.arrival_time || '—' }));
            row.appendChild(el('td', { text: stop.departure_time || '—' }));
            row.appendChild(el('td', { text: stop.stop_time !== null && stop.stop_time !== undefined ? stop.stop_time : '—' }));
            tbody.appendChild(row);
        });
        table.appendChild(tbody);

        block.appendChild(table);

        return block;
    }

    function renderResult(data) {
        resultEl.textContent = '';

        var description = renderDescription(data.train_description);
        if (description) {
            resultEl.appendChild(description);
        }

        var routes = data.routes || [];
        if (routes.length === 0) {
            resultEl.appendChild(el('p', { className: 'empty-state', text: 'Маршрут не найден.' }));
        } else {
            routes.forEach(function (route) {
                resultEl.appendChild(renderRouteBlock(route));
            });
        }

        resultEl.hidden = false;
    }

    function setLoading(isLoading) {
        loadingEl.hidden = !isLoading;
        submitBtn.disabled = isLoading;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        hideMessage();
        clearFieldErrors();
        resultEl.hidden = true;
        resultEl.textContent = '';

        var validation = validate();
        if (Object.keys(validation.errors).length > 0) {
            showFieldErrors(validation.errors);
            return;
        }

        setLoading(true);

        fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': JSON_CONTENT_TYPE },
            body: JSON.stringify(validation.payload),
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (json) {
                    return { status: response.status, body: json };
                });
            })
            .then(function (result) {
                var body = result.body;

                if (result.status === HTTP_STATUS.OK && body.success) {
                    renderResult(body.data || {});
                    return;
                }

                if (result.status === HTTP_STATUS.UNPROCESSABLE_ENTITY && body.errors) {
                    showFieldErrors(body.errors);
                    showMessage(body.message || 'Проверьте правильность заполнения формы.', 'error');
                    return;
                }

                if (result.status === HTTP_STATUS.TOO_MANY_REQUESTS) {
                    showMessage(body.message || 'Слишком много запросов. Повторите попытку позже.', 'warning');
                    return;
                }

                if (result.status === HTTP_STATUS.SERVICE_UNAVAILABLE) {
                    showMessage(body.message || 'Сервис временно недоступен.', 'warning');
                    return;
                }

                showMessage(body.message || 'Не удалось получить маршрут поезда.', 'error');
            })
            .catch(function () {
                showMessage('Не удалось связаться с сервером. Проверьте соединение и повторите попытку.', 'error');
            })
            .finally(function () {
                setLoading(false);
            });
    });
})();
