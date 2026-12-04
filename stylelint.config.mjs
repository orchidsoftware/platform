export default {
  extends: [
    "stylelint-config-standard-scss",
    "stylelint-config-recess-order",
  ],
  rules: {
    "no-descending-specificity": null,
    // Orchid extends Bootstrap utility classes in component styles.
    "scss/at-extend-no-missing-placeholder": null,
    // Select2 defines its own class names.
    "selector-class-pattern": "^(?:[a-z][a-z0-9]*(?:-[a-z0-9]+)*|select2-selection--single)$",
  },
};
