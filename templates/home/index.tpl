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

        <div class="form-row">
            <label for="date">Дата отправления</label>
            <input type="date" id="date" name="date" required>
            <span class="field-error" data-error-for="date"></span>
        </div>

        <button type="submit" id="submit-btn" class="submit-btn">Показать маршрут</button>
    </form>

    <div id="form-message" class="form-message" hidden></div>
    <div id="loading" class="loading" hidden>Запрашиваем расписание…</div>
    <div id="result" class="result" hidden></div>
</section>
{/block}
