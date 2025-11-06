/**
 * @file
 * JavaScript for Topic Filtering interface.
 */

(function ($, Drupal) {
  'use strict';

  /**
   * Enhanced Topic Filtering behavior.
   */
  Drupal.behaviors.topicFiltering = {
    attach: function (context, settings) {
      // Initialize filter condition management
      $('.filter-conditions-wrapper', context).once('topic-filtering').each(function() {
        var $wrapper = $(this);
        
        // Add visual feedback for condition rows
        $wrapper.find('.filter-condition-row').each(function(index) {
          $(this).addClass('condition-row-' + index);
        });
        
        // Update condition numbers when rows are added/removed
        $wrapper.on('DOMNodeInserted DOMNodeRemoved', function() {
          updateConditionNumbers($wrapper);
        });
      });

      // Field type aware value input suggestions and operator filtering
      $('select[name*="[field]"]', context).once('field-suggestions').on('change', function() {
        var $field = $(this);
        var $row = $field.closest('.filter-condition-row');
        var fieldName = $field.val();
        
        updateOperatorOptions($row, fieldName);
        updateValueInput($row, fieldName, $row.find('select[name*="[operator]"]').val());
      });

      // Operator aware value input behavior
      $('select[name*="[operator]"]', context).once('operator-behavior').on('change', function() {
        var $operator = $(this);
        var $row = $operator.closest('.filter-condition-row');
        var fieldName = $row.find('select[name*="[field]"]').val();
        var operatorType = $operator.val();
        
        updateValueInput($row, fieldName, operatorType);
      });

      // Handle "Select all" functionality in multi-select dropdowns
      $('select[multiple] option[value="select_all"]', context).once('select-all').each(function() {
        var $selectAll = $(this);
        var $select = $selectAll.parent();
        
        $select.on('change', function() {
          var selectAllSelected = $select.val() && $select.val().includes('select_all');
          
          if (selectAllSelected) {
            // Select all options except "select_all" itself
            var allValues = [];
            $select.find('option').each(function() {
              if ($(this).val() !== 'select_all') {
                allValues.push($(this).val());
              }
            });
            $select.val(allValues);
          }
        });
      });

      // Initialize existing rows
      $('.filter-condition-row', context).each(function() {
        var $row = $(this);
        var fieldName = $row.find('select[name*="[field]"]').val();
        var operator = $row.find('select[name*="[operator]"]').val();
        
        updateOperatorOptions($row, fieldName);
        updateValueInput($row, fieldName, operator);
      });

      // Preset button enhancement
      $('.preset-buttons .button', context).once('preset-enhancement').each(function() {
        var $button = $(this);
        var presetType = extractPresetType($button.attr('name'));
        
        // Add tooltip/description
        addPresetTooltip($button, presetType);
      });
    }
  };

  /**
   * Update condition numbers for visual reference.
   */
  function updateConditionNumbers($wrapper) {
    $wrapper.find('.filter-condition-row').each(function(index) {
      $(this).attr('data-condition-number', index + 1);
      
      // Update logic operator visibility
      var $logicSelect = $(this).find('select[name*="[logic]"]');
      if (index === 0) {
        $logicSelect.hide();
      } else {
        $logicSelect.show();
      }
    });
  }

  /**
   * Update value input suggestions based on field type.
   */
  function updateValueSuggestions($valueInput, fieldName) {
    var suggestions = getFieldSuggestions(fieldName);
    
    // Remove existing datalist
    $valueInput.removeAttr('list');
    $('#' + $valueInput.attr('id') + '-suggestions').remove();
    
    if (suggestions.length > 0) {
      // Create datalist
      var datalistId = $valueInput.attr('id') + '-suggestions';
      var $datalist = $('<datalist id="' + datalistId + '"></datalist>');
      
      suggestions.forEach(function(suggestion) {
        $datalist.append('<option value="' + suggestion.value + '">' + suggestion.label + '</option>');
      });
      
      $valueInput.attr('list', datalistId);
      $valueInput.after($datalist);
      
      // Update placeholder
      $valueInput.attr('placeholder', suggestions[0].placeholder || 'Enter value');
    }
  }

  /**
   * Update operator options based on field type (like your second screenshot).
   */
  function updateOperatorOptions($row, fieldName) {
    var $operatorSelect = $row.find('select[name*="[operator]"]');
    var currentOperator = $operatorSelect.val();
    
    // Define field-specific operators (matching your second screenshot)
    var fieldOperators = {
      'field_academic_year': ['is_one_of', 'is_none_of', 'equals', 'not_equals', 'contains', 'starts_with', 'is_empty', 'is_not_empty'],
      'field_department': ['is_one_of', 'is_none_of', 'equals', 'not_equals', 'contains', 'is_empty', 'is_not_empty'],
      'field_topic_status': ['is_one_of', 'is_none_of', 'equals', 'not_equals', 'is_empty', 'is_not_empty'],
      'status': ['is_one_of', 'equals', 'not_equals'],
      'field_positions_available': ['equals', 'not_equals', 'greater_than', 'less_than', 'greater_equal', 'less_equal', 'is_one_of'],
      'default': ['is_one_of', 'equals', 'not_equals', 'contains', 'not_contains', 'starts_with', 'ends_with', 'is_empty', 'is_not_empty']
    };
    
    var allowedOps = fieldOperators[fieldName] || fieldOperators['default'];
    
    // Hide/show operators based on field
    $operatorSelect.find('option').each(function() {
      var $option = $(this);
      var opValue = $option.val();
      
      if (allowedOps.includes(opValue) || opValue === '') {
        $option.show();
      } else {
        $option.hide();
      }
    });
    
    // Reset to first available option if current is not allowed
    if (currentOperator && !allowedOps.includes(currentOperator)) {
      $operatorSelect.val(allowedOps[0] || 'is_one_of');
    }
  }

  /**
   * Update value input based on field and operator (like your second screenshot).
   */
  function updateValueInput($row, fieldName, operator) {
    var $textInput = $row.find('input[name*="[value]"]');
    var $optionsSelect = $row.find('select[name*="[options]"]');
    
    // Fields that support dropdown selection (like your screenshots)
    var dropdownFields = ['field_academic_year', 'field_department', 'field_topic_status', 'status', 'field_positions_available'];
    var dropdownOperators = ['is_one_of', 'is_all_of', 'is_none_of'];
    
    var shouldShowDropdown = dropdownFields.includes(fieldName) && dropdownOperators.includes(operator);
    
    if (shouldShowDropdown) {
      // Show options dropdown (like your second screenshot)
      $optionsSelect.show();
      $textInput.hide();
    } else {
      // Show text input
      $textInput.show();
      $optionsSelect.hide();
    }
    
    // Handle operators that don't need values
    var noValueOperators = ['is_empty', 'is_not_empty'];
    if (noValueOperators.includes(operator)) {
      $textInput.hide();
      $optionsSelect.hide();
      $textInput.val(''); // Clear value
    }
    
    // Update placeholder for text input
    if ($textInput.is(':visible')) {
      updatePlaceholder($textInput, fieldName, operator);
    }
  }

  /**
   * Update placeholder text based on field and operator.
   */
  function updatePlaceholder($textInput, fieldName, operator) {
    var placeholders = {
      'field_academic_year': 'e.g., 2025-26, Phd, Masters',
      'field_department': 'e.g., Computer Science, Physics', 
      'field_topic_code': 'e.g., CS01, PHY15',
      'field_positions_available': 'e.g., 1, 2, 3',
      'field_application_deadline': 'e.g., 2025-12-31',
      'status': '1 for published, 0 for unpublished',
      'default': 'Enter value'
    };
    
    if (operator === 'is_empty' || operator === 'is_not_empty') {
      $textInput.attr('placeholder', 'No value needed');
    } else if (operator === 'in_list' || operator === 'not_in_list') {
      $textInput.attr('placeholder', 'Enter comma-separated values');
    } else {
      $textInput.attr('placeholder', placeholders[fieldName] || placeholders['default']);
    }
  }

  /**
   * Get field-specific suggestions.
   */
  function getFieldSuggestions(fieldName) {
    var suggestionMap = {
      'field_academic_year': [
        {value: '2024-25', label: 'Academic Year 2024-25', placeholder: 'e.g., 2025-26, Phd, Masters'},
        {value: '2025-26', label: 'Academic Year 2025-26'},
        {value: '2026-27', label: 'Academic Year 2026-27'},
        {value: 'Phd', label: 'PhD Program'},
        {value: 'Masters', label: 'Masters Program'}
      ],
      'field_topic_status': [
        {value: 'active', label: 'Active', placeholder: 'active, inactive, draft'},
        {value: 'inactive', label: 'Inactive'},
        {value: 'draft', label: 'Draft'}
      ],
      'status': [
        {value: '1', label: 'Published', placeholder: '1 for published, 0 for unpublished'},
        {value: '0', label: 'Unpublished'}
      ],
      'field_positions_available': [
        {value: '1', label: '1 position', placeholder: 'Number of positions (1, 2, 3, etc.)'},
        {value: '2', label: '2 positions'},
        {value: '3', label: '3 positions'}
      ]
    };
    
    return suggestionMap[fieldName] || [];
  }

  /**
   * Update value input behavior based on operator.
   */
  function updateValueInputBehavior($valueInput, operatorType) {
    // Reset input type and attributes
    $valueInput.attr('type', 'text').removeAttr('readonly');
    
    switch (operatorType) {
      case 'is_empty':
      case 'is_not_empty':
      case 'is_null':
      case 'is_not_null':
        // These operators don't need values
        $valueInput.attr('readonly', true).val('').attr('placeholder', 'No value needed');
        break;
        
      case 'greater_than':
      case 'less_than':
      case 'greater_equal':
      case 'less_equal':
        $valueInput.attr('placeholder', 'Enter number or date');
        break;
        
      case 'in_list':
      case 'not_in_list':
        $valueInput.attr('placeholder', 'Enter comma-separated values');
        break;
        
      case 'contains':
      case 'not_contains':
      case 'starts_with':
      case 'ends_with':
        $valueInput.attr('placeholder', 'Enter text to search');
        break;
        
      default:
        $valueInput.attr('placeholder', 'Enter value');
    }
  }

  /**
   * Extract preset type from button name.
   */
  function extractPresetType(buttonName) {
    var matches = buttonName.match(/preset_.*?_(.+)$/);
    return matches ? matches[1] : '';
  }

  /**
   * Add tooltip to preset buttons.
   */
  function addPresetTooltip($button, presetType) {
    var tooltips = {
      'current_year': 'Filter topics for current academic year (2025-26)',
      'active_only': 'Show only active and published topics',
      'with_positions': 'Show topics with available positions',
      'summer_2025': 'Complete filter for Summer 2025 applications',
      'clear_all': 'Remove all filter conditions'
    };
    
    if (tooltips[presetType]) {
      $button.attr('title', tooltips[presetType]);
    }
  }

  /**
   * Live preview of filter results (if needed in future).
   */
  function previewFilterResults(webformId, conditions) {
    // This could make an AJAX call to preview the number of topics
    // that would be shown with current conditions
    console.log('Preview for webform:', webformId, 'Conditions:', conditions);
  }

})(jQuery, Drupal);