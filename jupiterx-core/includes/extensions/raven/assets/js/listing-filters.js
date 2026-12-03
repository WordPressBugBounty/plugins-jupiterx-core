(function(){function r(e,n,t){function o(i,f){if(!n[i]){if(!e[i]){var c="function"==typeof require&&require;if(!f&&c)return c(i,!0);if(u)return u(i,!0);var a=new Error("Cannot find module '"+i+"'");throw a.code="MODULE_NOT_FOUND",a}var p=n[i]={exports:{}};e[i][0].call(p.exports,function(r){var n=e[i][1][r];return o(n||r)},p,p.exports,r,e,n,t)}return n[i].exports}for(var u="function"==typeof require&&require,i=0;i<t.length;i++)o(t[i]);return o}return r})()({1:[function(require,module,exports){
/**
 * Jupiter X Listings: Listing Filters front end.
 *
 * Filters that target the same Loop Grid share one group. A change (or the Apply button)
 * collects every filter value of the group, mirrors it in the URL (?jxf_{filterId}=value)
 * and re-renders the grid over AJAX. Grids that use the archive query reload the page instead.
 *
 * Events on document: `jx-listing-filters:change` (gridId, state) before a refresh and
 * `jx-listing-filters:rendered` (gridId, state) after the new items are in the page.
 *
 * @param {Function} $ jQuery.
 */
(function ($) {
  const settings = window.jupiterxListingFilters || {},
    PREFIX = settings.prefix || 'jxf_',
    i18n = settings.i18n || {},
    GRID_SELECTOR = '.elementor-widget-raven-loop-grid',
    LOOP_FILTER_SELECTOR = '.elementor-widget-raven-loop-filter .jupiterx-loop-filter',
    WIDGETS = ['raven-listing-filter', 'raven-listing-range-filter', 'raven-listing-search-filter', 'raven-listing-sort-filter', 'raven-listing-date-filter', 'raven-listing-rating-filter', 'raven-listing-apply-filters', 'raven-listing-active-filters'],
    groups = {};
  const encodeItem = value => String(value).replace(/%/g, '%25').replace(/,/g, '%2C');

  // The Elementor editor preview renders the widgets statically: no AJAX, no navigation.
  const isEditMode = () => !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());

  // Ctrl/Cmd/Shift/Alt or a non-primary button: let the browser open the link its own way.
  const isModifiedClick = event => event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button && 0 !== event.button;

  /**
   * Listing Filter values in the current URL (?jxf_{id}=value).
   *
   * @return {Object} Values keyed by filter ID.
   */
  const getUrlState = () => {
    const state = {};
    new URL(window.location.href).searchParams.forEach((value, key) => {
      if (0 === key.indexOf(PREFIX) && '' !== value) {
        state[key.substring(PREFIX.length)] = value;
      }
    });
    return state;
  };

  /**
   * Grid a Raven Loop Filter refreshes, mirroring its own target lookup.
   *
   * @param {jQuery} $filter `.jupiterx-loop-filter` element.
   * @return {string} Loop Grid element ID.
   */
  const getLoopFilterTarget = $filter => {
    const widgetId = String($filter.attr('data-target-widget-id') || '').trim();
    if (widgetId) {
      return widgetId;
    }
    let selector = String($filter.attr('data-target-selector') || '').trim(),
      $grid = $();
    if (selector) {
      selector = /^[.#\[]/.test(selector) ? selector : `.elementor-element-${selector}`;
      try {
        $grid = $(selector).first();
        $grid = $grid.is(GRID_SELECTOR) ? $grid : $grid.closest(GRID_SELECTOR);
      } catch (error) {
        $grid = $();
      }
    }
    if (!$grid.length) {
      const $widget = $filter.closest('.elementor-widget');
      $grid = $widget.closest('.elementor-container, .e-con, .elementor-section, .elementor-widget-wrap').find(GRID_SELECTOR).first();
      $grid = $grid.length ? $grid : $(GRID_SELECTOR).first();
    }
    return $grid.attr('data-id') || '';
  };

  /**
   * Term picked in a Raven Loop Filter that targets a grid, so a Listing Filters refresh keeps it.
   *
   * @param {string} gridId Loop Grid element ID.
   * @return {Object|null} `{ taxonomy, term_id }` or null.
   */
  const getLoopFilterTerm = gridId => {
    let term = null;
    $(LOOP_FILTER_SELECTOR).each((index, element) => {
      const $filter = $(element),
        termId = parseInt($filter.find('.jupiterx-loop-filter__item.is-active').attr('data-term-id'), 10);
      if (termId > 0 && getLoopFilterTarget($filter) === gridId) {
        term = {
          taxonomy: $filter.attr('data-taxonomy'),
          term_id: termId
        };
        return false;
      }
    });
    return term;
  };
  let statusRegion = null;

  /**
   * Announce the refreshed results to screen readers.
   *
   * @param {jQuery} $grid Loop Grid widget.
   */
  const announce = $grid => {
    const count = $grid.find('.jupiterx-loop-grid__item').length,
      template = 1 === count ? i18n.result : i18n.results;
    if (!template) {
      return;
    }
    if (!statusRegion) {
      statusRegion = $('<div class="jupiterx-listing-filters__status" role="status" aria-live="polite" aria-atomic="true"></div>').appendTo(document.body);
    }
    statusRegion.text(count ? template.replace('%d', count) : i18n.noResults || '');
  };

  // Prefix of a grid's own page parameter (?jxp_{grid ID}=N) on pages with several grids.
  const PAGE_PREFIX = 'jxp_';

  /**
   * Page number of a pagination link.
   *
   * @param {string}  href    Link.
   * @param {string}  gridId  Loop Grid element ID.
   * @param {boolean} ownOnly Only the grid's own parameter counts (page 1 without it).
   * @return {number} Page number.
   */
  const getPageFromUrl = (href, gridId, ownOnly = false) => {
    const own = gridId ? new URL(href, window.location.href).searchParams.get(PAGE_PREFIX + gridId) : null;
    if (own || ownOnly) {
      return Math.max(1, parseInt(own, 10) || 1);
    }
    const match = String(href).match(/\/page\/(\d+)/) || String(href).match(/[?&]paged?=(\d+)/);
    return match ? parseInt(match[1], 10) : 1;
  };

  /**
   * One filter widget.
   */
  class Filter {
    constructor($element, config) {
      this.$element = $element;
      this.config = config;
      this.id = config.id;
      this.applyOn = config.applyOn || 'change';
      this.group = null;
    }
    isConnected() {
      return document.body.contains(this.$element[0]);
    }
    bind() {}
    getValue() {
      return '';
    }
    reset() {}
    getChips() {
      return [];
    }
    changed() {
      if (this.group) {
        this.group.onFilterChange(this);
      }
    }
    chipText(text) {
      return this.config.label ? `${this.config.label}: ${text}` : text;
    }
  }
  class ChoicesFilter extends Filter {
    bind() {
      const ui = this.config.ui;
      if ('select' === ui) {
        this.$element.on('change', 'select', () => this.changed());
        return;
      }
      if ('buttons' === ui) {
        this.$element.on('click', '.jupiterx-listing-filter__button', event => {
          this.toggleButton($(event.currentTarget));
          this.changed();
        });
        return;
      }
      this.$element.on('change', 'input', () => this.changed());
    }
    toggleButton($button) {
      const $buttons = this.$element.find('.jupiterx-listing-filter__button'),
        value = String($button.attr('data-value'));
      if ('' === value || !this.config.multiple) {
        $buttons.removeClass('is-active').attr('aria-pressed', 'false');
        $button.addClass('is-active').attr('aria-pressed', 'true');
        return;
      }
      const active = !$button.hasClass('is-active');
      $button.toggleClass('is-active', active).attr('aria-pressed', active ? 'true' : 'false');
      const anyActive = $buttons.filter('.is-active').not('[data-value=""]').length > 0;
      $buttons.filter('[data-value=""]').toggleClass('is-active', !anyActive).attr('aria-pressed', anyActive ? 'false' : 'true');
    }
    getSelected() {
      const ui = this.config.ui;
      if ('select' === ui) {
        const $option = this.$element.find('select option:selected');
        return $option.length && '' !== $option.val() ? [{
          value: $option.val(),
          label: $.trim($option.text()).replace(/^(—\s)+/, '')
        }] : [];
      }
      if ('buttons' === ui) {
        return this.$element.find('.jupiterx-listing-filter__button.is-active').not('[data-value=""]').map((index, button) => ({
          value: $(button).attr('data-value'),
          label: $.trim($(button).find('.jupiterx-listing-filter__option-label').text())
        })).get();
      }
      return this.$element.find('input:checked').filter((index, input) => '' !== input.value).map((index, input) => ({
        value: input.value,
        label: $.trim($(input).closest('label').find('.jupiterx-listing-filter__option-label').text())
      })).get();
    }
    getValue() {
      return this.getSelected().map(item => encodeItem(item.value)).join(',');
    }
    deselect(value) {
      const ui = this.config.ui;
      if ('select' === ui) {
        this.$element.find('select').val('');
      } else if ('buttons' === ui) {
        this.$element.find('.jupiterx-listing-filter__button').filter((index, button) => $(button).attr('data-value') === value).removeClass('is-active').attr('aria-pressed', 'false');
        if (!this.$element.find('.jupiterx-listing-filter__button.is-active').length) {
          this.$element.find('.jupiterx-listing-filter__button[data-value=""]').addClass('is-active').attr('aria-pressed', 'true');
        }
      } else {
        this.$element.find('input').filter((index, input) => input.value === value).prop('checked', false);
        if ('radio' === ui) {
          this.$element.find('input[value=""]').prop('checked', true);
        }
      }
    }
    reset() {
      this.getSelected().forEach(item => this.deselect(item.value));
    }
    getChips() {
      return this.getSelected().map(item => ({
        text: this.chipText(item.label),
        item: encodeItem(item.value),
        remove: () => this.deselect(item.value)
      }));
    }
  }
  class RangeFilter extends Filter {
    bind() {
      const $element = this.$element,
        boxes = '.jupiterx-listing-filter__input';
      this.$min = $element.find('.jupiterx-listing-filter__range-min, .jupiterx-listing-filter__input-min');
      this.$max = $element.find('.jupiterx-listing-filter__range-max, .jupiterx-listing-filter__input-max');
      this.lastValid = this.readRange();
      $element.on('input', 'input[type=range]', event => this.sync($(event.currentTarget)));
      $element.on('change', 'input[type=range]', event => {
        this.sync($(event.currentTarget));
        this.changed();
      });

      // Number boxes are text with a decimal keyboard: parse what was typed; text that isn't
      // a number is flagged and not applied, the applied value stays.
      $element.on('change', boxes, event => {
        const $box = $(event.currentTarget);
        if (!this.validate($box)) {
          return;
        }
        this.sync($box);
        this.changed();
      });
      $element.on('input', boxes, event => this.setInvalid($(event.currentTarget), false));
      $element.on('keydown', boxes, event => this.step(event));
    }
    getBounds() {
      return [parseFloat(this.config.min), parseFloat(this.config.max)];
    }

    /**
     * A typed number: null when empty, NaN when it isn't a number.
     *
     * Accepts the widget's separators and both "." and "," as the decimal mark: "150,5" and
     * "150.5" are 150.5; with "," as thousands separator "1,250" is 1250.
     *
     * @param {string} text Typed text.
     * @return {number|null} Number.
     */
    parseNumber(text) {
      const raw = String(text).trim().replace(/[\s\u00a0']/g, '');
      if ('' === raw) {
        return null;
      }
      if (!/^-?[\d.,]+$/.test(raw)) {
        return NaN;
      }
      const separators = raw.match(/[.,]/g) || [],
        last = separators[separators.length - 1];
      let decimal = last;

      // A single kind of separator, each followed by three digits, set as the thousands separator: grouping.
      if (last && separators.every(char => char === last) && last === (this.config.thousand || ',') && raw.split(last).slice(1).every(part => 3 === part.length)) {
        decimal = '';
      } else if (last && separators.filter(char => char === last).length > 1) {
        return NaN;
      }
      const index = decimal ? raw.lastIndexOf(decimal) : raw.length,
        number = Number(raw.slice(0, index).replace(/[.,]/g, '') + (decimal ? '.' + raw.slice(index + 1) : ''));
      return Number.isFinite(number) ? number : NaN;
    }
    toBoxText(number) {
      return String(number).replace('.', this.config.decimal || '.');
    }
    validate($box) {
      const valid = !Number.isNaN(this.parseNumber($box.val()));
      this.setInvalid($box, !valid);
      if (!valid && $box[0].reportValidity) {
        $box[0].reportValidity();
      }
      return valid;
    }
    setInvalid($box, invalid) {
      if ($box[0].setCustomValidity) {
        $box[0].setCustomValidity(invalid ? i18n.invalidNumber || 'Invalid number' : '');
      }
      if (invalid) {
        $box.attr('aria-invalid', 'true');
      } else {
        $box.removeAttr('aria-invalid');
      }
    }

    // Arrow Up/Down step the number box like a number input.
    step(event) {
      if ('ArrowUp' !== event.key && 'ArrowDown' !== event.key) {
        return;
      }
      const $box = $(event.currentTarget),
        [min, max] = this.getBounds(),
        bound = $box.is('.jupiterx-listing-filter__input-min') ? min : max,
        step = parseFloat(this.config.step) || 1,
        current = this.parseNumber($box.val()),
        base = null === current || Number.isNaN(current) ? bound : current,
        next = Math.min(max, Math.max(min, base + ('ArrowUp' === event.key ? step : -step)));
      event.preventDefault();
      $box.val(this.toBoxText(Math.round(next * 1e6) / 1e6)).trigger('change');
    }

    /**
     * Current range: the number box (it keeps the typed value, the slider snaps to its step),
     * else the slider. An empty box is an open end; text that isn't a number keeps the last valid value.
     *
     * @return {Array} From and to.
     */
    readRange() {
      const [min, max] = this.getBounds(),
        last = this.lastValid || [min, max],
        read = ($inputs, bound, previous) => {
          const $box = $inputs.filter('.jupiterx-listing-filter__input');
          if ($box.length) {
            const number = this.parseNumber($box.val());
            if (null === number) {
              return bound;
            }
            return Number.isNaN(number) ? previous : number;
          }
          const value = parseFloat($inputs.filter('[type=range]').val());
          return isNaN(value) ? bound : value;
        };
      return [read(this.$min, min, last[0]), read(this.$max, max, last[1])];
    }
    getRange() {
      const [from, to] = this.readRange();
      return from <= to ? [from, to] : [to, from];
    }
    sync($source) {
      const [min, max] = this.getBounds(),
        isMin = $source.is('.jupiterx-listing-filter__range-min, .jupiterx-listing-filter__input-min'),
        typed = $source.is('.jupiterx-listing-filter__input') ? this.parseNumber($source.val()) : parseFloat($source.val()),
        bound = isMin ? min : max;
      (isMin ? this.$min : this.$max).not($source).each((index, input) => {
        if ('range' === input.type) {
          // An emptied box leaves that end open: the slider goes to its bound, not its midpoint.
          $(input).val(null === typed ? bound : typed);
        } else {
          $(input).val(this.toBoxText(typed));
          this.setInvalid($(input), false);
        }
      });
      this.lastValid = this.readRange();
      const [from, to] = this.getRange(),
        span = max - min || 1;
      this.$element.find('.jupiterx-listing-filter__range').css({
        '--jx-range-from': (from - min) / span * 100 + '%',
        '--jx-range-to': (to - min) / span * 100 + '%'
      });
      this.$element.find('.jupiterx-listing-filter__range-from').text(this.format(from));
      this.$element.find('.jupiterx-listing-filter__range-to').text(this.format(to));
    }
    format(number) {
      const decimals = parseInt(this.config.decimals, 10) || 0,
        parts = Number(number).toFixed(decimals).split('.');
      parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, this.config.thousand || '');
      return (this.config.prefix || '') + parts.join(this.config.decimal || '.') + (this.config.suffix || '');
    }
    getValue() {
      const [min, max] = this.getBounds(),
        [from, to] = this.getRange();
      if (from <= min && to >= max) {
        return '';
      }
      return `${from > min ? from : ''}_${to < max ? to : ''}`;
    }
    reset() {
      const [min, max] = this.getBounds();
      this.$min.filter('[type=range]').val(min);
      this.$max.filter('[type=range]').val(max);
      this.$min.filter('.jupiterx-listing-filter__input').val(this.toBoxText(min));
      this.$max.filter('.jupiterx-listing-filter__input').val(this.toBoxText(max));
      this.$element.find('.jupiterx-listing-filter__input').each((index, box) => this.setInvalid($(box), false));
      this.sync(this.$min.first());
    }
    getChips() {
      if ('' === this.getValue()) {
        return [];
      }
      const [from, to] = this.getRange();
      return [{
        text: this.chipText(`${this.format(from)} — ${this.format(to)}`),
        remove: () => this.reset()
      }];
    }
  }
  class SearchFilter extends Filter {
    bind() {
      let timer = null;
      this.$input = this.$element.find('.jupiterx-listing-filter__input');
      this.$element.on('submit', 'form', event => {
        event.preventDefault();
        if ('button' === this.applyOn && this.group) {
          this.group.apply();
          return;
        }
        this.changed();
      });

      // Native clear button of type=search.
      this.$input.on('search', () => {
        if ('' === this.getValue()) {
          this.changed();
        }
      });
      if (this.config.live) {
        this.$input.on('input', () => {
          clearTimeout(timer);
          timer = setTimeout(() => this.changed(), 500);
        });
      }
    }
    getValue() {
      return $.trim(this.$input.val() || '');
    }
    reset() {
      this.$input.val('');
    }
    getChips() {
      const value = this.getValue();
      return value ? [{
        text: this.chipText(`“${value}”`),
        remove: () => this.reset()
      }] : [];
    }
  }
  class SortFilter extends Filter {
    bind() {
      this.$element.on('change', 'select, input', () => this.changed());
    }
    getValue() {
      if ('radio' === this.config.ui) {
        return this.$element.find('input:checked').val() || '';
      }
      return this.$element.find('select').val() || '';
    }
    reset() {
      this.$element.find('select').val('');
      this.$element.find('input').prop('checked', false);
    }
  }
  class DateFilter extends Filter {
    bind() {
      this.$from = this.$element.find('.jupiterx-listing-filter__date-from');
      this.$to = this.$element.find('.jupiterx-listing-filter__date-to');
      this.typing = false;
      this.timer = null;
      this.committed = this.getValue();

      // Chrome fires `change` for every typed year digit (0002, 0020, 0202, 2026): only a
      // complete date counts, and a typed date applies after a pause, on Enter or on leaving
      // the field. A date picked in the calendar applies at once.
      this.$element.on('keydown', 'input', event => {
        if ('Enter' === event.key) {
          this.commit();
          return;
        }
        if ('Tab' !== event.key && 'Escape' !== event.key) {
          this.typing = true;
        }
      });
      this.$element.on('change', 'input', event => {
        const value = event.currentTarget.value;
        if ('' !== value && !this.isComplete(value)) {
          return;
        }
        clearTimeout(this.timer);
        if (this.typing) {
          this.timer = setTimeout(() => this.commit(), 800);
          return;
        }
        this.commit();
      });
      this.$element.on('focusout', 'input', () => {
        if (this.typing) {
          this.commit();
          return;
        }
        setTimeout(() => this.limit(), 0);
      });
      this.limit();
    }

    /**
     * A full, plausible date (year 1000 or later): a typed year passes through 0002, 0020, 0202.
     *
     * @param {string} value Input value.
     * @return {boolean} Whether the date is complete.
     */
    isComplete(value) {
      const match = /^(\d{4})-\d{2}-\d{2}$/.exec(value || '');
      return !!match && parseInt(match[1], 10) >= 1000;
    }
    dateOf($input) {
      const value = $input.val();
      return this.isComplete(value) ? value : '';
    }

    // Apply the current dates once (repeated change events and leaving the field add nothing).
    commit() {
      clearTimeout(this.timer);
      this.typing = false;
      this.order();
      if (this.getValue() === this.committed) {
        return;
      }
      this.committed = this.getValue();
      this.changed();
    }

    /**
     * From after To: swap them, like the Range Filter does (only once both dates are complete).
     */
    order() {
      const from = this.dateOf(this.$from),
        to = this.dateOf(this.$to);
      if (from && to && from > to) {
        this.$from.val(to);
        this.$to.val(from);
      }

      // After the focus change (leaving From commits it while the focus moves to To).
      setTimeout(() => this.limit(), 0);
    }

    /**
     * The date pickers don't offer a From after the To (and the reverse). Chrome loses the
     * focus or typed digits of a date input whose min/max changes while it has the focus,
     * so the focused input gets its limit when it loses the focus.
     */
    limit() {
      const active = this.$element[0].ownerDocument.activeElement,
        set = ($input, name, value) => {
          if ($input[0] !== active && value !== ($input.attr(name) || '')) {
            $input.attr(name, value || null);
          }
        };
      set(this.$from, 'max', this.dateOf(this.$to));
      set(this.$to, 'min', this.dateOf(this.$from));
    }

    /**
     * A YYYY-MM-DD date in the site's date format (the common PHP date characters).
     *
     * @param {string} value Date.
     * @return {string} Formatted date.
     */
    formatDate(value) {
      const config = this.config,
        [year, month, day] = value.split('-').map(part => parseInt(part, 10)),
        weekday = new Date(year, month - 1, day).getDay(),
        pad = number => (number < 10 ? '0' : '') + number,
        suffix = number => {
          if (number > 3 && number < 21) {
            return 'th';
          }
          return {
            1: 'st',
            2: 'nd',
            3: 'rd'
          }[number % 10] || 'th';
        },
        tokens = {
          d: pad(day),
          j: day,
          S: suffix(day),
          D: (config.weekdaysShort || [])[weekday],
          l: (config.weekdays || [])[weekday],
          F: (config.months || [])[month - 1],
          M: (config.monthsShort || [])[month - 1],
          m: pad(month),
          n: month,
          Y: year,
          y: String(year).slice(-2)
        };
      if (!config.dateFormat || !year || !month || !day) {
        return value;
      }
      let output = '';
      for (let index = 0; index < config.dateFormat.length; index++) {
        const char = config.dateFormat[index];
        if ('\\' === char) {
          index++;
          output += config.dateFormat[index] || '';
        } else {
          output += undefined !== tokens[char] ? String(tokens[char]) : char;
        }
      }
      return output;
    }
    getValue() {
      const from = this.dateOf(this.$from),
        to = this.dateOf(this.$to);
      return from || to ? `${from}_${to}` : '';
    }
    reset() {
      clearTimeout(this.timer);
      this.typing = false;
      this.committed = '';
      this.$from.val('');
      this.$to.val('');
      this.limit();
    }
    getChips() {
      const from = this.dateOf(this.$from),
        to = this.dateOf(this.$to);
      if (!from && !to) {
        return [];
      }
      let text = `${this.formatDate(from)} — ${this.formatDate(to)}`;
      if (!to) {
        text = (this.config.fromText || '%s').replace('%s', this.formatDate(from));
      } else if (!from) {
        text = (this.config.untilText || '%s').replace('%s', this.formatDate(to));
      }
      return [{
        text: this.chipText(text),
        remove: () => this.reset()
      }];
    }
  }
  class RatingFilter extends Filter {
    bind() {
      this.$element.on('click', '.jupiterx-listing-filter__star', event => {
        const value = parseInt($(event.currentTarget).attr('data-value'), 10);

        // Clicking the picked rating again clears it.
        this.set(value === this.value ? 0 : value);
        this.changed();
      });

      // Radio group keys: arrows move to and pick the previous/next star, Home/End the first/last.
      this.$element.on('keydown', '.jupiterx-listing-filter__star', event => {
        const $stars = this.$element.find('.jupiterx-listing-filter__star'),
          index = $stars.index(event.currentTarget),
          rtl = 'rtl' === $(event.currentTarget).closest('[dir]').attr('dir'),
          keys = {
            ArrowRight: rtl ? -1 : 1,
            ArrowLeft: rtl ? 1 : -1,
            ArrowDown: 1,
            ArrowUp: -1
          };
        let next = -1;
        if (undefined !== keys[event.key]) {
          next = Math.min($stars.length - 1, Math.max(0, index + keys[event.key]));
        } else if ('Home' === event.key) {
          next = 0;
        } else if ('End' === event.key) {
          next = $stars.length - 1;
        }
        if (next < 0) {
          return;
        }
        event.preventDefault();
        const value = parseInt($stars.eq(next).attr('data-value'), 10);
        $stars.eq(next).trigger('focus');
        if (value !== this.value) {
          this.set(value);
          this.changed();
        }
      });
      this.value = this.$element.find('.jupiterx-listing-filter__star[aria-checked="true"]').attr('data-value') || 0;
      this.value = parseInt(this.value, 10);
    }
    set(value) {
      this.value = value;
      this.$element.find('.jupiterx-listing-filter__star').each((index, star) => {
        const starValue = parseInt($(star).attr('data-value'), 10);
        $(star).toggleClass('is-active', starValue <= value).attr('aria-checked', starValue === value ? 'true' : 'false');
        // Roving tabindex: the picked star, or the first one when none is picked.
        $(star).attr('tabindex', starValue === (value || 1) ? '0' : '-1');
      });
    }
    getValue() {
      return this.value ? String(this.value) : '';
    }
    reset() {
      this.set(0);
    }
    getChips() {
      if (!this.value) {
        return [];
      }

      // Read as "4 stars" (the star's own name), shown as stars.
      const name = this.$element.find(`.jupiterx-listing-filter__star[data-value="${this.value}"]`).attr('aria-label') || String(this.value);
      return [{
        text: this.chipText('★'.repeat(this.value)),
        label: this.chipText(name),
        remove: () => this.reset()
      }];
    }
  }
  class ApplyFilters extends Filter {
    bind() {
      this.$element.on('click', '.jupiterx-listing-filter__apply', () => this.group && this.group.apply());
      this.$element.on('click', '.jupiterx-listing-filter__reset', () => this.group && this.group.reset());
    }
  }
  class ActiveFilters extends Filter {
    render(chips) {
      const $chips = this.$element.find('.jupiterx-listing-filter__chips').empty();
      chips.forEach(chip => {
        const $chip = $('<button type="button" class="jupiterx-listing-filter__chip"></button>');
        $chip.append($('<span class="jupiterx-listing-filter__chip-text"></span>').text(chip.text));
        $chip.append('<span class="jupiterx-listing-filter__chip-remove" aria-hidden="true">×</span>');
        if (this.config.removeText) {
          $chip.attr('aria-label', this.config.removeText.replace('%s', chip.label || chip.text));
        }
        $chip.on('click', () => {
          const index = $chips.children('.jupiterx-listing-filter__chip').index($chip);
          this.group.removeChip(chip);
          this.focusChip(index);
        });
        $chips.append($chip);
      });
      if (chips.length && this.config.clearText) {
        $('<button type="button" class="jupiterx-listing-filter__clear"></button>').text(this.config.clearText).on('click', () => {
          this.group.reset();
          this.group.focusGrid();
        }).appendTo($chips);
      }
      this.$element.toggleClass('is-empty', !chips.length);
    }

    /**
     * After a removal, focus the chip now at that position (or the last one), else the grid.
     *
     * @param {number} index Position of the removed chip.
     */
    focusChip(index) {
      const $chips = this.$element.find('.jupiterx-listing-filter__chip');
      if ($chips.length) {
        $chips.eq(Math.min(index, $chips.length - 1)).trigger('focus');
        return;
      }
      this.group.focusGrid();
    }
  }
  const TYPES = {
    choices: ChoicesFilter,
    range: RangeFilter,
    search: SearchFilter,
    sort: SortFilter,
    date: DateFilter,
    rating: RatingFilter,
    apply: ApplyFilters,
    active: ActiveFilters
  };

  /**
   * Filters, buttons and chips that target one Loop Grid.
   */
  class Group {
    constructor(gridId) {
      this.gridId = gridId;
      this.members = [];
      this.request = null;
      // Applied state and its chips. Until the first change they follow the rendered (URL) state.
      this.applied = null;
      this.appliedChips = [];
      this.frozen = false;
    }
    add(member) {
      this.members = this.members.filter(item => item.isConnected());
      this.members.push(member);
      member.group = this;
      if (!this.frozen) {
        this.applied = this.getState();
        this.appliedChips = this.collectChips();
      }
      this.renderChips();
    }
    collectChips() {
      const chips = [];
      this.getFilters().forEach(filter => {
        filter.getChips().forEach(chip => chips.push(Object.assign({
          filterId: filter.id
        }, chip)));
      });
      return chips;
    }
    getFilters() {
      return this.members.filter(member => member.isConnected() && !(member instanceof ApplyFilters) && !(member instanceof ActiveFilters));
    }
    getGrid() {
      return $(`${GRID_SELECTOR}[data-id="${this.gridId}"]`).first();
    }
    getState() {
      const state = {};
      this.getFilters().forEach(filter => {
        const value = filter.getValue();
        if ('' !== value) {
          state[filter.id] = value;
        }
      });
      return state;
    }
    onFilterChange(filter) {
      if ('change' === filter.applyOn) {
        this.apply();
        return;
      }

      // Waits for the Apply button: chips and pagination keep the applied state.
      this.frozen = true;
    }
    renderChips() {
      this.members.filter(member => member instanceof ActiveFilters && member.isConnected()).forEach(active => active.render(this.appliedChips));
    }

    /**
     * Remove one applied value without applying values that wait for the Apply button.
     *
     * @param {Object} chip Chip from collectChips().
     */
    removeChip(chip) {
      const state = Object.assign({}, this.applied || {}),
        id = chip.filterId;
      chip.remove();
      if (undefined !== chip.item && state[id]) {
        const rest = state[id].split(',').filter(item => item !== chip.item);
        if (rest.length) {
          state[id] = rest.join(',');
        } else {
          delete state[id];
        }
      } else {
        delete state[id];
      }
      this.apply(1, '', state, this.appliedChips.filter(item => item !== chip));
    }
    focusGrid() {
      const $grid = this.getGrid();
      if (!$grid.length) {
        return;
      }
      if (undefined === $grid.attr('tabindex')) {
        $grid.attr('tabindex', '-1');
      }
      $grid[0].focus({
        preventScroll: true
      });
    }
    reset() {
      this.getFilters().forEach(filter => filter.reset());
      this.apply();
    }

    /**
     * Whether the grid keeps its own page number (?jxp_{grid ID}=N): with several grids on
     * the page a shared /page/N/ would page all of them.
     *
     * @return {boolean} Whether to use the grid's page parameter.
     */
    usesPageParam() {
      // Count the grids of the grid's own Elementor document, as the server does.
      const $document = this.getGrid().closest('[data-elementor-id]'),
        $grids = $document.find(GRID_SELECTOR).filter((index, grid) => $(grid).closest('[data-elementor-id]').is($document));
      return $grids.length > 1 || new URL(window.location.href).searchParams.has(PAGE_PREFIX + this.gridId);
    }
    buildUrl(state, href) {
      // Start from the current URL so the state of other grids' filters is kept;
      // a pagination link only contributes its page number.
      const url = new URL(window.location.href);
      if (this.usesPageParam()) {
        // The shared /page/N/ belongs to the other grids: leave it, set this grid's own page.
        const page = href ? getPageFromUrl(href, this.gridId, true) : 1;
        if (page > 1) {
          url.searchParams.set(PAGE_PREFIX + this.gridId, page);
        } else {
          url.searchParams.delete(PAGE_PREFIX + this.gridId);
        }
      } else {
        url.pathname = url.pathname.replace(/\/page\/\d+\/?$/, '/');
        url.searchParams.delete('paged');
      }
      if (href && !this.usesPageParam()) {
        const target = new URL(href, window.location.href);
        url.pathname = target.pathname;
        if (target.searchParams.has('paged')) {
          url.searchParams.set('paged', target.searchParams.get('paged'));
        }
      }
      this.getFilters().forEach(filter => url.searchParams.delete(PREFIX + filter.id));
      Object.keys(state).forEach(id => url.searchParams.set(PREFIX + id, state[id]));
      return url.toString();
    }

    /**
     * Refresh the grid.
     *
     * @param {number} paged     Page number.
     * @param {string} href      Pagination link that was clicked.
     * @param {Object} state     State to apply instead of the current values.
     * @param {Array}  chips     Chips of that state.
     */
    apply(paged = 1, href = '', state = null, chips = null) {
      // Pagination keeps the applied state; Apply and changes take the current values.
      if (!state) {
        state = href && this.applied ? this.applied : this.getState();
        chips = href && this.applied ? this.appliedChips : this.collectChips();
      }
      const $grid = this.getGrid(),
        url = this.buildUrl(state, href),
        gridSettings = $grid.data('settings') || {},
        postId = $grid.closest('[data-elementor-id]').attr('data-elementor-id');
      this.applied = state;
      this.appliedChips = chips || [];
      this.frozen = true;
      this.renderChips();
      if (!$grid.length || !postId || 'true' === gridSettings.is_archive_template || !settings.ajaxUrl) {
        window.location.assign(url);
        return;
      }
      if (this.request) {
        this.request.abort();
      }
      $(document).trigger('jx-listing-filters:change', [this.gridId, state]);
      $grid.addClass('jupiterx-listing-filters-loading').attr('aria-busy', 'true');
      const data = {
        action: 'raven_loop_grid_render',
        render: 'element',
        post_id: postId,
        model_id: this.gridId,
        paged,
        filters: state,
        page_url: url
      };
      if (this.usesPageParam()) {
        data.page_param = PAGE_PREFIX + this.gridId;
      }

      // Keep the term picked in a Raven Loop Filter on the same grid.
      const term = getLoopFilterTerm(this.gridId);
      if (term) {
        data.taxonomy = term.taxonomy;
        data.term_id = term.term_id;
      }
      this.request = $.post(settings.ajaxUrl, data);
      this.request.done(response => {
        if (!response || !response.success || !response.data) {
          window.location.assign(url);
          return;
        }
        $grid.html(response.data.element || '');
        if (window.history && window.history.replaceState) {
          window.history.replaceState(window.history.state, '', url);
        }
        this.runHandlers($grid);
        announce($grid);
        if (paged > 1 || href) {
          const top = $grid.offset().top - 100,
            reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          if (window.scrollY > top) {
            window.scrollTo({
              top,
              behavior: reduceMotion ? 'auto' : 'smooth'
            });
          }

          // The clicked link is gone: keep keyboard focus in the grid.
          if (href) {
            this.focusGrid();
          }
        }
        $(document).trigger('jx-listing-filters:rendered', [this.gridId, state]);
      }).fail((xhr, status) => {
        if ('abort' !== status) {
          window.location.assign(url);
        }
      }).always((response, status) => {
        if ('abort' !== status) {
          this.request = null;
          $grid.removeClass('jupiterx-listing-filters-loading').removeAttr('aria-busy');
        }
      });
    }
    runHandlers($grid) {
      if (!window.elementorFrontend || !elementorFrontend.elementsHandler) {
        return;
      }

      // The grid wrapper keeps its global handlers (animations, motion effects, sticky):
      // re-running them would stack another copy. Re-init only the Loop Grid's own handler,
      // whose Load More / Infinite Scroll markup was just replaced, and the new items.
      const widgetType = $grid.attr('data-widget_type');
      if (widgetType && elementorFrontend.hooks) {
        elementorFrontend.hooks.doAction(`frontend/element_ready/${widgetType}`, $grid, $);
      }
      $grid.find('.elementor-element').each((index, element) => {
        elementorFrontend.elementsHandler.runReadyTrigger(element);
      });
    }
  }
  const getTargetId = ($element, config) => {
    if (config.target) {
      if ($(`${GRID_SELECTOR}[data-id="${config.target}"]`).length) {
        return config.target;
      }

      // A CSS ID set in the grid's Advanced tab.
      const $byCssId = $(`${GRID_SELECTOR}[id="${config.target}"]`).first();
      return $byCssId.length ? $byCssId.attr('data-id') : config.target;
    }
    const $document = $element.closest('[data-elementor-id]'),
      $grid = ($document.length ? $document : $(document.body)).find(GRID_SELECTOR).first();
    return $grid.attr('data-id') || '';
  };
  const register = $scope => {
    if (isEditMode()) {
      return;
    }
    $($scope).find('.jupiterx-listing-filter').addBack('.jupiterx-listing-filter').each((index, element) => {
      const $element = $(element);
      if ($element.data('jxListingFilter')) {
        return;
      }
      let config = {};
      try {
        config = JSON.parse($element.attr('data-jx-filter') || '{}');
      } catch (error) {
        return;
      }
      const Type = TYPES[config.type],
        gridId = getTargetId($element, config);
      if (!Type || !gridId) {
        return;
      }
      const filter = new Type($element, config);
      $element.data('jxListingFilter', filter);
      filter.bind();
      groups[gridId] = groups[gridId] || new Group(gridId);
      groups[gridId].add(filter);
    });
  };

  // AJAX pagination for grids with filters: keep the filter state, skip the page reload.
  $(document).on('click', `${GRID_SELECTOR} .jupiterx-loop-grid__pagination a`, function (event) {
    const $grid = $(this).closest(GRID_SELECTOR),
      group = groups[$grid.attr('data-id')],
      gridSettings = $grid.data('settings') || {};
    if (!group || 'true' === gridSettings.is_archive_template || isModifiedClick(event)) {
      return;
    }
    event.preventDefault();
    group.apply(getPageFromUrl(this.href, group.gridId, group.usesPageParam()), this.href);
  });

  // A Raven Loop Filter on a grid with Listing Filters sends the filter values too, so picking
  // a term keeps the filtered results. Requests of grids without Listing Filters are left as they are.
  $.ajaxPrefilter(options => {
    if (isEditMode() || 'string' !== typeof options.data || -1 === options.data.indexOf('action=raven_loop_grid_render') || /(^|&)render=element/.test(options.data)) {
      return;
    }
    const params = new URLSearchParams(options.data),
      gridId = params.get('model_id');
    if (!gridId) {
      return;
    }

    // Load More / Infinite Scroll of a grid with Listing Filters: keep the Loop Filter's term.
    if (!params.get('taxonomy')) {
      const term = groups[gridId] ? getLoopFilterTerm(gridId) : null;
      if (term) {
        options.data += '&' + $.param(term);
      }
      return;
    }
    if (/(^|&)filters(%5B|\[)/.test(options.data)) {
      return;
    }

    // Until a filter is applied, the state is the one the page was rendered with (the URL).
    const group = groups[gridId],
      state = group && group.applied ? group.applied : getUrlState();
    if ($.isEmptyObject(state)) {
      return;
    }
    options.data += '&' + $.param({
      filters: state
    });
  });
  const init = () => {
    WIDGETS.forEach(name => {
      elementorFrontend.hooks.addAction(`frontend/element_ready/${name}.default`, register);
    });
  };
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    init();
  } else {
    $(window).on('elementor/frontend/init', init);
  }

  // Late script loads: pick up filters whose ready hook already fired.
  $(window).on('load', () => register(document.body));
  window.JupiterXListingFilters = {
    groups,
    register
  };
})(jQuery);

},{}]},{},[1]);
