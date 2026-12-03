(function(){function r(e,n,t){function o(i,f){if(!n[i]){if(!e[i]){var c="function"==typeof require&&require;if(!f&&c)return c(i,!0);if(u)return u(i,!0);var a=new Error("Cannot find module '"+i+"'");throw a.code="MODULE_NOT_FOUND",a}var p=n[i]={exports:{}};e[i][0].call(p.exports,function(r){var n=e[i][1][r];return o(n||r)},p,p.exports,r,e,n,t)}return n[i].exports}for(var u="function"==typeof require&&require,i=0;i<t.length;i++)o(t[i]);return o}return r})()({1:[function(require,module,exports){
/**
 * Raven Form Calculated field: recomputes its value whenever another field changes.
 *
 * The rules match the server's Formula class (classes/formula.php) and both sides must give
 * the same result: numbers, + - * / ( ), commas and min, max, round, ceil, floor, abs; field
 * references [field id="custom_id"]; rounding half away from zero; division by zero gives 0;
 * a calculated field used in another formula counts with its rounded value, and a loop between
 * calculated fields makes all of them empty; a result of 1e15 or more is invalid.
 *
 * @param {Function} $ jQuery.
 */
(function ($) {
  const FIELD_PATTERN = /\[field[^\]]*id="([\w\-]+)"[^\]]*\]/g,
    MAX_DECIMALS = 10,
    MAX_RESULT = 1e15,
    POWERS = [1, 10, 100, 1000, 10000, 100000, 1000000, 10000000, 100000000, 1000000000, 10000000000];

  // Round half away from zero after trimming float noise to 15 significant digits (same as PHP).
  const roundHalfAway = (value, decimals = 0) => {
    const places = Math.max(-MAX_DECIMALS, Math.min(MAX_DECIMALS, Math.trunc(decimals))),
      factor = POWERS[Math.abs(places)];
    let scaled = places >= 0 ? Math.abs(value) * factor : Math.abs(value) / factor;
    if (!isFinite(scaled)) {
      return value;
    }
    scaled = Number(scaled.toExponential(14));
    const rounded = Math.floor(scaled + 0.5),
      result = places >= 0 ? rounded / factor : rounded * factor;
    if (result === 0) {
      return 0;
    }
    return value < 0 ? -result : result;
  };
  const format = (value, decimals) => {
    const places = Math.max(0, Math.min(MAX_DECIMALS, Math.trunc(decimals)));
    return roundHalfAway(value, places).toFixed(places);
  };

  // Unicode spaces beyond ASCII that \s matches; PHP uses the same list (Formula::get_unicode_spaces()).
  const UNICODE_SPACES = /[\u00a0\u1680\u2000-\u200a\u2028\u2029\u202f\u205f\u3000\ufeff]/g;

  // Arabic-Indic, Persian and full-width digits, minus signs and separators as ASCII (same as PHP).
  const toAscii = text => text.replace(/[\u0660-\u0669]/g, char => String(char.charCodeAt(0) - 0x0660)).replace(/[\u06f0-\u06f9]/g, char => String(char.charCodeAt(0) - 0x06f0)).replace(/[\uff10-\uff19]/g, char => String(char.charCodeAt(0) - 0xff10)).replace(/[\u2212\ufe63\uff0d]/g, '-').replace(/[\u066b\uff0e]/g, '.').replace(/[\u066c\uff0c]/g, ',').replace(UNICODE_SPACES, '');

  // Number in a field value; see Formula::to_number() for the rules.
  const toNumber = value => {
    if (Array.isArray(value)) {
      return value.reduce((total, item) => total + toNumber(item), 0);
    }
    const text = toAscii(String(value === null || value === undefined ? '' : value)).replace(/[^0-9A-Za-z.,+\-]/g, ''),
      found = text.match(/-?(?:[0-9][0-9.,]*|[.,][0-9][0-9.,]*)([eE][\-+]?[0-9]+)?/);
    if (!found) {
      return 0;
    }
    const exponent = found[1] || '';
    let number = found[0].substring(0, found[0].length - exponent.length);
    const dot = number.lastIndexOf('.'),
      comma = number.lastIndexOf(',');
    if (dot !== -1 && comma !== -1) {
      number = comma > dot ? number.replace(/\./g, '').replace(/,/g, '.') : number.replace(/,/g, '');
    } else if (comma !== -1) {
      const isDecimal = number.split(',').length === 2 && !/^-?[1-9][0-9]{0,2},[0-9]{3}$/.test(number);
      number = isDecimal ? number.replace(',', '.') : number.replace(/,/g, '');
    } else if (number.split('.').length > 2) {
      number = number.replace(/\./g, '');
    }
    const match = number.match(/^-?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)/);
    return match ? parseFloat(match[0] + exponent) : 0;
  };

  // Evaluate an expression with numbers and @N references (values[ N ]).
  const parse = (expression, values = []) => {
    const tokens = expression.match(/\s*([0-9]*\.?[0-9]+(?:[eE][\-+]?[0-9]+)?|@[0-9]+|[a-z]+|[+\-*/(),])\s*/g);
    if (!tokens || tokens.join('') !== expression) {
      return null;
    }
    const list = tokens.map(token => token.trim());
    let position = 0;
    const peek = () => list[position];
    let parseExpression = null;
    const callFunction = (name, args) => {
      switch (name) {
        case 'min':
          return Math.min(...args);
        case 'max':
          return Math.max(...args);
        case 'round':
          return roundHalfAway(args[0], args.length > 1 ? args[1] : 0);
        case 'ceil':
          return Math.ceil(args[0]);
        case 'floor':
          return Math.floor(args[0]);
        case 'abs':
          return Math.abs(args[0]);
      }
      return null;
    };
    const parseFunction = name => {
      position++;
      if (peek() !== '(') {
        return null;
      }
      position++;
      const args = [parseExpression()];
      while (peek() === ',') {
        position++;
        args.push(parseExpression());
      }
      if (peek() !== ')' || args.includes(null)) {
        return null;
      }
      position++;
      return callFunction(name, args);
    };
    const parseFactor = () => {
      const token = peek();
      if (token === undefined) {
        return null;
      }
      if (token === '-' || token === '+') {
        position++;
        const value = parseFactor();
        if (value === null) {
          return null;
        }
        return token === '-' ? -value : value;
      }
      if (token === '(') {
        position++;
        const value = parseExpression();
        if (peek() !== ')') {
          return null;
        }
        position++;
        return value;
      }
      if (token.charAt(0) === '@') {
        position++;
        const index = parseInt(token.substring(1), 10);
        return index < values.length ? values[index] : null;
      }
      if (/^[0-9.]/.test(token)) {
        position++;
        return parseFloat(token);
      }
      if (['min', 'max', 'round', 'ceil', 'floor', 'abs'].includes(token)) {
        return parseFunction(token);
      }
      return null;
    };
    const parseTerm = () => {
      let value = parseFactor();
      while (value !== null && (peek() === '*' || peek() === '/')) {
        const operator = list[position++],
          right = parseFactor();
        if (right === null) {
          return null;
        }
        if (operator === '*') {
          value *= right;
        } else {
          value = right === 0 ? 0 : value / right;
        }
      }
      return value;
    };
    parseExpression = () => {
      let value = parseTerm();
      while (value !== null && (peek() === '+' || peek() === '-')) {
        const operator = list[position++],
          right = parseTerm();
        if (right === null) {
          return null;
        }
        value = operator === '+' ? value + right : value - right;
      }
      return value;
    };
    const result = parseExpression();

    // Results from 1e15 on lose precision: invalid, as on the server.
    return result === null || position !== list.length || !isFinite(result) || Math.abs(result) >= MAX_RESULT ? null : result;
  };

  // Evaluate a formula; getValue( id ) returns a number, a raw field value, or null for a value
  // that can't be used (the result is then null too).
  const evaluate = (formula, getValue) => {
    let usable = true;
    const numbers = [],
      expression = String(formula).replace(UNICODE_SPACES, ' ').replace(FIELD_PATTERN, (match, id) => {
        const value = getValue(id);
        usable = usable && value !== null;
        numbers.push(typeof value === 'number' ? value : toNumber(value === null ? '' : value));
        return `@${numbers.length - 1}`;
      });
    const result = parse(expression, numbers);
    return usable ? result : null;
  };

  // Forms with Create Post or a Calculated field (the only ones that load this script).
  const GUARD_FORM = '.raven-field-calculated, input[name="jupiterx_cp_hp"]',
    DOT_MESSAGE = window.jupiterxRavenCalculated && window.jupiterxRavenCalculated.useDot || 'Enter a number. Use a dot (.) for decimals.';
  const isGuardForm = form => !!form && 'FORM' === form.nodeName && $(form).find(GUARD_FORM).length > 0;
  const isGuardNumber = target => !!target && 'number' === target.type && isGuardForm(target.form);

  // Why a number field can't be used ('' when it can): the browser can't read it, it breaks
  // min, max or step, or WebKit silently dropped a typed character (2,5 -> 25).
  const numberError = input => {
    const validity = input.validity || {};
    if ($(input).data('ravenDroppedCharacter')) {
      return DOT_MESSAGE;
    }
    if (validity.badInput || validity.rangeOverflow || validity.rangeUnderflow || validity.stepMismatch) {
      return input.validationMessage || DOT_MESSAGE;
    }
    return '';
  };

  // Show the messages of unusable number fields; returns the first such field.
  const showNumberErrors = $form => {
    let first = null;
    $form.find('input[type="number"]').each((index, input) => {
      const message = numberError(input),
        $group = $(input).closest('.raven-field-group');
      $group.find('small.raven-field-number-error').remove();
      if (message) {
        $group.addClass('raven-field-invalid').append($('<small class="raven-form-text raven-field-number-error"></small>').text(message));
        first = first || input;
      } else if (!$group.find('small').length) {
        $group.removeClass('raven-field-invalid');
      }
    });
    return first;
  };

  // A typed or pasted decimal comma becomes a dot: WebKit drops the comma (2,5 -> 25) and
  // Firefox empties the field. When that's not possible, the field is marked unusable.
  const insertDot = (input, text) => {
    if (!document.execCommand('insertText', false, text.replace(/,/g, '.'))) {
      $(input).data('ravenDroppedCharacter', true).trigger('input');
    }
  };
  document.addEventListener('keydown', event => {
    if (',' === event.key && isGuardNumber(event.target)) {
      event.preventDefault();
      insertDot(event.target, ',');
    }
  }, true);
  document.addEventListener('beforeinput', event => {
    const input = event.target;
    if (!isGuardNumber(input)) {
      return;
    }
    if (0 === String(event.inputType).indexOf('delete')) {
      $(input).removeData('ravenDroppedCharacter');
      return;
    }
    if ('string' === typeof event.data && -1 !== event.data.indexOf(',')) {
      event.preventDefault();
      insertDot(input, event.data);
      return;
    }

    // WebKit reports a character it dropped as an empty insertion.
    if ('insertText' === event.inputType && '' === event.data) {
      $(input).data('ravenDroppedCharacter', true);
    }
  }, true);

  // No submit while a number field can't be used (runs before the form's own handler).
  document.addEventListener('submit', event => {
    if (!isGuardForm(event.target)) {
      return;
    }
    const first = showNumberErrors($(event.target));
    if (first) {
      event.preventDefault();
      event.stopImmediatePropagation();
      first.focus();
    }
  }, true);

  // Raw value of a regular field by its custom ID: checked checkboxes/radios and multiple selects are listed.
  const getFieldValue = ($form, id) => {
    const values = [];
    let usable = true;
    $form.find(`[data-custom-id="${id}"]`).not('.raven-field-calculated input').each((index, input) => {
      const $input = $(input);
      if ('number' === input.type && numberError(input)) {
        usable = false;
      }
      if ($input.is(':checkbox, :radio') && !$input.is(':checked')) {
        return;
      }
      values.push($input.val());
    });
    if (!usable) {
      return null;
    }
    return values.length === 1 ? values[0] : values;
  };
  const update = $form => {
    const $fields = $form.find('.raven-field-calculated'),
      formulas = {},
      results = {},
      state = {};
    $fields.each((index, element) => {
      const id = $(element).find('input[type="hidden"]').attr('data-custom-id');
      if (id) {
        formulas[id] = element;
      }
    });
    const index = element => $fields.index(element);

    // Compute a calculated field after the calculated fields it refers to.
    const compute = element => {
      const $field = $(element),
        id = $field.find('input[type="hidden"]').attr('data-custom-id') || `#${index(element)}`;
      if (state[id]) {
        // A field still being computed means a loop.
        return state[id] === 'done' ? results[id] : null;
      }
      state[id] = 'computing';
      let valid = true;
      const formula = String($field.attr('data-formula') || ''),
        precision = parseInt($field.attr('data-precision'), 10) || 0,
        result = evaluate(formula, ref => {
          if (!Object.prototype.hasOwnProperty.call(formulas, ref)) {
            return getFieldValue($form, ref);
          }
          const value = compute(formulas[ref]);
          valid = valid && value !== null;
          return value;
        });
      results[id] = !valid || result === null ? null : roundHalfAway(result, Math.max(0, precision));
      state[id] = 'done';
      return results[id];
    };
    $fields.each((position, element) => {
      const $field = $(element),
        value = compute(element),
        precision = parseInt($field.attr('data-precision'), 10) || 0,
        text = value === null ? '' : format(value, precision);
      $field.find('.raven-field-calculated__value').text(text);
      $field.find('input[type="hidden"]').val(text);
    });
  };
  const init = () => {
    $('form').has(GUARD_FORM).each((position, form) => {
      const $form = $(form);
      if ($form.data('ravenCalculated')) {
        return;
      }
      $form.data('ravenCalculated', true);
      $form.on('input change', ':input', event => {
        if ('number' === event.target.type) {
          if ('' === event.target.value && !(event.target.validity || {}).badInput) {
            $(event.target).removeData('ravenDroppedCharacter');
          }
          showNumberErrors($form);
        }
        update($form);
      });
      // Values are reset after the event.
      $form.on('reset', () => setTimeout(() => {
        $form.find('input[type="number"]').removeData('ravenDroppedCharacter');
        showNumberErrors($form);
        update($form);
      }));
      update($form);
    });
  };

  // Exposed for tests that compare the browser and server results.
  window.jupiterxRavenFormula = {
    toNumber,
    roundHalfAway,
    format,
    parse,
    evaluate
  };
  $(init);
  $(window).on('elementor/frontend/init', () => {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/raven-form.default', init);
    }
  });
})(jQuery);

},{}]},{},[1]);
