<div class="dropdown-item">
    <div class="form-check table-column-option">
        <input type="checkbox"
               checked
               class="custom-control-input"
               id="{{ $slug }}"
               form="table-columns-select"
               data-action="table#toggleColumn"
               data-default-hidden="{{ $defaultHidden }}"
               data-column="{{ $slug }}"
        >
        <label class="form-check-label table-column-label" for="{{ $slug }}">
            {{ $title }}
        </label>
    </div>
</div>
