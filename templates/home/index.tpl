{extends file="layout.tpl"}

{block name=title}Маршрут поезда{/block}

{block name=content}
<section class="search-card">
    <h1 class="search-card__title">Узнать маршрут поезда</h1>
    <p class="search-card__hint">
        Укажите номер поезда, коды станций отправления/прибытия и дату, чтобы получить маршрут следования.
    </p>

    <form id="train-form" class="train-form" novalidate>
        <div class="form-row">
            <label for="train">Номер поезда</label>
            <input type="text" id="train" name="train" placeholder="016А" autocomplete="off" required>
            <span class="field-error" data-error-for="train"></span>
        </div>

        <div class="form-row">
            <label for="from">Станция отправления (код)</label>
            <input type="text" id="from" name="from" placeholder="2000000" inputmode="numeric" autocomplete="off" required>
            <span class="field-error" data-error-for="from"></span>
        </div>

        <div class="form-row">
            <label for="to">Станция прибытия (код)</label>
            <input type="text" id="to" name="to" placeholder="2004000" inputmode="numeric" autocomplete="off" required>
            <span class="field-error" data-error-for="to"></span>
        </div>

        <div class="form-row form-row--inline">
            <div class="form-field">
                <label for="day">День отправления</label>
                <input type="number" id="day" name="day" min="1" max="31" required>
                <span class="field-error" data-error-for="day"></span>
            </div>

            <div class="form-field">
                <label for="month">Месяц отправления</label>
                <select id="month" name="month" required>
                    <option value="">Выберите месяц</option>
                    <option value="1">Январь</option>
                    <option value="2">Февраль</option>
                    <option value="3">Март</option>
                    <option value="4">Апрель</option>
                    <option value="5">Май</option>
                    <option value="6">Июнь</option>
                    <option value="7">Июль</option>
                    <option value="8">Август</option>
                    <option value="9">Сентябрь</option>
                    <option value="10">Октябрь</option>
                    <option value="11">Ноябрь</option>
                    <option value="12">Декабрь</option>
                </select>
                <span class="field-error" data-error-for="month"></span>
            </div>
        </div>

        <button type="submit" id="submit-btn" class="submit-btn">Показать маршрут</button>
    </form>

    <div id="form-message" class="form-message" hidden></div>
    <div id="loading" class="loading" hidden>Запрашиваем расписание…</div>
    <div id="result" class="result" hidden></div>
</section>
{/block}
