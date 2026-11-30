(function () {
    'use strict';

    var TRAIN_PATTERN = /^[0-9]{1,4}[А-ЯЁ]{0,3}$/;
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
    var STATION_PATTERN = /^[0-9]{4,8}$/;

    var form = document.getElementById('train-form');
    var submitBtn = document.getElementById('submit-btn');
    var loadingEl = document.getElementById('loading');
    var messageEl = document.getElementById('form-message');
    var resultEl = document.getElementById('result');

    if (!form) {
        return;
    }

    function fieldValue(name) {
        return form.elements[name].value.trim();
    }

    function validate() {
        var errors = {};

        var train = normalizeTrain(fieldValue('train'));
        var from = fieldValue('from');
        var to = fieldValue('to');
        var day = fieldValue('day');
        var month = fieldValue('month');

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

        var dayNum = Number(day);
        if (!day || !Number.isInteger(dayNum) || dayNum < 1 || dayNum > 31) {
            errors.day = 'Укажите день отправления (1-31).';
        }

        var monthNum = Number(month);
        if (!month || !Number.isInteger(monthNum) || monthNum < 1 || monthNum > 12) {
            errors.month = 'Укажите месяц отправления (1-12).';
        }

        if (!errors.day && !errors.month && day && month && !isRealDate(dayNum, monthNum)) {
            errors.day = 'Такой даты не существует.';
        }

        return {
            errors: errors,
            payload: { train: train, from: from, to: to, day: dayNum, month: monthNum },
        };
    }

    function isRealDate(day, month) {
        var d = new Date(2024, month - 1, day);
        return d.getMonth() === month - 1 && d.getDate() === day;
    }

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

        Object.keys(errors).forEach(function (field) {
            var errorEl = form.querySelector('[data-error-for="' + field + '"]');
            var inputEl = form.elements[field];

            if (errorEl) {
                errorEl.textContent = errors[field];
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

        fetch('/api/train-route', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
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

                if (result.status === 200 && body.success) {
                    renderResult(body.data || {});
                    return;
                }

                if (result.status === 422 && body.errors) {
                    showFieldErrors(body.errors);
                    showMessage(body.message || 'Проверьте правильность заполнения формы.', 'error');
                    return;
                }

                if (result.status === 429) {
                    showMessage(body.message || 'Слишком много запросов. Повторите попытку позже.', 'warning');
                    return;
                }

                if (result.status === 503) {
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
