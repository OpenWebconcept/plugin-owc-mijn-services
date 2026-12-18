/**
 * Requires design tokens for the colour, typography and spacing of the front-end CSS, see "Design tokens" in the README.
 */

const keywords = [ 'inherit', 'initial', 'unset', 'revert', 'none', '0', 'auto', 'normal' ];

// Arithmetic on tokens, such as calc(var(--a) * 2), as long as it adds no length of its own.
const tokenMath = '/^(calc|min|max|clamp)\\((?!.*(?<![\\w-])\\d*\\.?\\d+(px|r?em|%|vh|vw|vmin|vmax|ch|ex)).*\\)$/';

// Forced colours mode replaces the theme with the user's own colours, through these system colours.
const systemColors = '/^(AccentColor|AccentColorText|ActiveText|ButtonBorder|ButtonFace|ButtonText|Canvas|CanvasText|Field|FieldText|GrayText|Highlight|HighlightText|LinkText|Mark|MarkText|SelectedItem|SelectedItemText|VisitedText)$/';

const colorValues = [ ...keywords, 'currentColor', 'currentcolor', 'transparent', systemColors ];

// The -1px margin belongs to the visually hidden pattern for text that only screen readers read.
const marginValues = [ ...keywords, tokenMath, '-1px' ];

/**
 * Returns the token rule, with the given values allowed on top for the properties they are listed under.
 *
 * @param {Object<string, string[]>} exceptions Allowed values per property.
 * @return {Array} The rule's options.
 */
const tokens = ( exceptions = {} ) => [
	[ '/color$/', 'fill', 'stroke', 'font', 'font-family', 'font-size', 'font-weight', 'line-height', 'letter-spacing', '/^margin/', '/^padding/', 'gap', 'row-gap', 'column-gap' ],
	{
		expandShorthand: true,
		ignoreFunctions: false,
		ignoreValues: {
			'': [ ...keywords, tokenMath ],
			'/color$/': colorValues,
			fill: colorValues,
			stroke: colorValues,
			'/^margin/': marginValues,
			...exceptions,
		},
	},
];

// Den Haag's icons are 1.5rem, without a token, and every Den Haag stylesheet that shows an icon includes that rule.
const iconSize = { 'font-size': [ ...keywords, tokenMath, '1.5rem' ] };

module.exports = {
	plugins: [ 'stylelint-declaration-strict-value' ],
	rules: {
		'scale-unlimited/declaration-strict-value': tokens(),
	},
	overrides: [
		{
			files: [ 'parts/gemeente-denhaag-*.css' ],
			rules: {
				'scale-unlimited/declaration-strict-value': tokens( iconSize ),
			},
		},
		{
			// Den Haag's tabs bring the number badge, which sets a minimum font size and a line height of its own.
			files: [ 'parts/gemeente-denhaag-tab.css' ],
			rules: {
				'scale-unlimited/declaration-strict-value': tokens( {
					'font-size': [ ...keywords, tokenMath, 'max(var(--nl-number-badge-font-size),1rem)' ],
					'line-height': [ ...keywords, tokenMath, '1' ],
				} ),
			},
		},
		{
			// Den Haag's process steps space their header and nested steps with fixed values.
			files: [ 'parts/gemeente-denhaag-process-steps.css' ],
			rules: {
				'scale-unlimited/declaration-strict-value': tokens( {
					...iconSize,
					gap: [ ...keywords, tokenMath, '16px', '24px' ],
					'/^margin/': [ ...marginValues, '48px', 'calc(var(--denhaag-step-marker-size) + 16px)' ],
				} ),
			},
		},
	],
};
