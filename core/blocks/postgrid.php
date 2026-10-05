<?php

defined( 'ABSPATH' ) || exit;
/**
 * Registers the `roobely/postgrid` block on server.
 *
 * @since 1.1.0
 */
function roobely_register_block_postgrid()
{
	// Check if the register function exists.
	if (!function_exists('register_block_type')) {
		return;
	}
	register_block_type(
		'roobely/postgrid',
		array(
			'attributes' => array(
				'uniqueId' => array(
					'type' => 'string',
					'default' => '',
				),
				//general
				'postType' => array(
					'type' => 'string',
					'default' => 'post',
				),
				'taxonomy' => array(
					'type' => 'string',
					'default' => 'categories',
				),
				'taxonomyType' => array(
					'type' => 'string',
					'default' => 'category',
				),
				'categories' => array(
					'type' => 'array',
					'default' => [],
					'items'   => [
						'type' => 'object'
					],
				),
				'customTaxonomies' => array(
					'type' => 'array',
					'default' => [],
					'items'   => [
						'type' => 'object'
					],
				),
				'tags' => array(
					'type' => 'array',
					'default' => [],
					'items'   => [
						'type' => 'object'
					],
				),
				'order' => array(
					'type'    => 'string',
					'default' => 'desc',
				),
				'orderBy' => array(
					'type'    => 'string',
					'default' => 'date',
				),
				//layout
				'layout' => array(
					'type' => 'number',
					'default' => 1
				),
				'style' => array(
					'type' => 'number',
					'default' => 1
				),
				'column' => array(
					'type' => 'object',
					'default' => array('md' => 3, 'sm' => 2, 'xs' => 1),
				),

				//content
				'level' => array(
					'type' => 'number',
					'default' => 2
				),
				'showTitle' => array(
					'type' => 'boolean',
					'default' => true
				),
				'titlePosition' => array(
					'type' => 'boolean',
					'default' => true,
				),
				'showCategory' => array(
					'type' => 'string',
					'default' => 'default',
				),
				'categoryPosition' => array(
					'type' => 'string',
					'default' => 'leftTop',
				),
				'badgePosition' => array(
					'type' => 'string',
					'default' => 'default',
				),
				'badgePadding' => array(
					'type' => 'object',
					'default' => (object) [
						'paddingType' => 'custom',
						'unit' => 'px',
					],
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 2,],
								(object) ['key' => 'style', 'relation' => '!=', 'value' => 4],
								(object) ['key' => 'badgePosition', 'relation' => '!=', 'value' => 'default'],
							],
							'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-post-grid-wrapper .roobely-postgrid-cat-position'
						]
					]
				),
				'showDates' => array(
					'type' => 'boolean',
					'default' => true
				),
				'showComment' => array(
					'type' => 'boolean',
					'default' => true
				),
				'showAuthor' => array(
					'type' => 'boolean',
					'default' => true
				),
				'showExcerpt' => array(
					'type' => 'boolean',
					'default' => true
				),
				'excerptLimit' => array(
					'type' => 'number',
					'default' => 20
				),
				'showReadMore' => array(
					'type' => 'boolean',
					'default' => false
				),
				'verticalAlignment' => array(
					'type'    => 'string',
					'default' => 'center',
				),
				'items' => array(
					'type' => 'number',
					'default' => 2,
				),
				'excerptCharLength' => array(
					'type' => 'number',
					'default' => 45,
				),
				'postsToShow' => array(
					'type' => 'number',
					'default' => 4,
				),
				'excerptLength' => array(
					'type'    => 'number',
					'default' => 55,
				),
				//pagination
				'enablePagination' => array(
					'type' => 'boolean',
					'default' => true
				),
				//                    'paginationType' => array(
				//						'type' => 'string',
				//						'default' => 'pagition'
				//					),
				'page' => array(
					'type' => 'number',
					'default' => 1,
				),
				'pageAlignment' => array(
					'type' => 'string',
					'default' => 'center',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination {text-align: {{pageAlignment}};}'
					]]
				),
				'paginationTypography' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				'pagesColor' => array(
					'type' => 'string',
					'default' => '',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *{color: {{pagesColor}};}'
					]]
				),
				'pagesHoverColor' => array(
					'type' => 'string',
					'default' => 'center',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > a:hover, ' .
							'{{ROOBELY}} .roobely-postgrid-pagination > button:hover{color: {{pagesHoverColor}};}'
					]]
				),
				'pagesActiveColor' => array(
					'type' => 'string',
					'default' => 'center',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *.current{color: {{pagesActiveColor}};}'
					]]
				),

				'pagesbgColor' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				'pagesbgHoverColor' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination a:hover, ' .
							'{{ROOBELY}} .roobely-postgrid-pagination button:hover'
					]]
				),
				'pagesbgActiveColor' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > .current'
					]]
				),

				'pagesBorder' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				'pagesHoverBorder' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > a:hover, ' .
							'{{ROOBELY}} .roobely-postgrid-pagination > button:hover'
					]]
				),
				'pagesActiveBorder' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *.current '
					]]
				),
				'pagesShadow' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				'pagesHoverShadow' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > a:hover, ' .
							'{{ROOBELY}} .roobely-postgrid-pagination > button:hover'
					]]
				),
				'pagesActiveShadow' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *.current'
					]]
				),
				'pagesBorderRadius' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				'pagePadding' => array(
					'type' => 'object',
					'default' => (object) [
						'openPadding' => 1,
						'paddingType' => 'custom',
						'custom' => [
							'md' => '0 20 0 20',
						],
						'unit' => 'px'
					],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				'pageMargin' => array(
					'type' => 'object',
					'default' => (object) [
						'openMargin' => 1,
						'marginType' => 'custom',
						'custom' => [
							'md' => '20 7 12 7',
						],
						'unit' => 'px'
					],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'enablePagination', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-pagination > *'
					]]
				),
				//Seperator
				'showSeparator' => array(
					'type' => 'boolean',
					'default' => true
				),

				'separatorColor' => array(
					'type'    => 'string',
					'default' => '#e5e5e5',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '==', 'value' => 1],
							(object) ['key' => 'showSeparator', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-1:not(:last-child) {border-bottom-color: {{separatorColor}};}'
					]]
				),

				'separatorHeight' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 1,
						'unit' => 'px'
					),
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'style', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'showSeparator', 'relation' => '==', 'value' => true]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-1:not(:last-child){border-bottom-style: solid;border-bottom-width: {{separatorHeight}};}'
						],
					],
				),

				'separatorSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 20,
						'unit' => 'px'
					),
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'style', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'showSeparator', 'relation' => '==', 'value' => true]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-1:not(:last-child){padding-bottom: {{separatorSpace}};margin-bottom: {{separatorSpace}};}'
						],
					],
				),


				//card
				'cardBackground' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 2]],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-2'
						]
					]
				),
				'cardBorder' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'widthType' => 'global',
						'global' => (object) array(
							'md' => '1',
						),
					),
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 2]],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-2'
						]
					]
				),
				'cardBorderRadius' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openBorderRadius' => true,
						'radiusType' => 'global',
						'global' => (object) array(
							'md' => 10,
						),
					),
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 2]],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-2'
						]
					]
				),
				'cardSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 25,
						'unit' => 'px'
					),
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 2]],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-2:not(:last-child) {margin-bottom: {{cardSpace}};}'
						]
					]
				),
				'cardPadding' => array(
					'type' => 'object',
					'default' => (object) [
						'openPadding' => 1,
						'paddingType' => 'global',
						'unit' => 'px',
						'global' => (object) ['md' => 25],
					],
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 2]],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-2'
						]
					]
				),
				'cardBoxShadow' => array(
					'type' => 'object',
					'default' => (object) array(
						'blur' => 8,
						'color' => "rgba(0,0,0,0.10)",
						'horizontal' => 0,
						'inset' => 0,
						'openShadow' => true,
						'spread' => 0,
						'vertical' => 4
					),
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 2]],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-2'
						]
					]
				),

				//scart
				'stackBg' => array(
					'type' => 'object',
					'default' => (object) [],
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-3 .roobely-post-list-wrapper .roobely-post-list-content'
						],
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 2],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-grid-view.roobely-postgrid-style-3 .roobely-post-grid-content'
						]
					]
				),
				'stackBorderRadius' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openBorderRadius' => true,
						'radiusType' => 'global',
						'global' => (object) array(
							'md' => 10,
						),
					),
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-3 .roobely-post-list-wrapper .roobely-post-list-content'
						],
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 2],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-grid-view.roobely-postgrid-style-3 .roobely-post-grid-content'
						]
					]
				),
				'stackWidth' => array(
					'type' => 'object',
					'default' => (object) array(),

					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 2],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-grid-view.roobely-postgrid-style-3 .roobely-post-grid-img + .roobely-post-grid-content {width: {{stackWidth}};}'
						]
					]
				),
				'stackSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 40,
						'unit' => 'px'
					),
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-3:not(:last-child) {margin-bottom: {{stackSpace}};}'
						]
					]

				),
				'stackPadding' => array(
					'type' => 'object',
					'default' => (object) [
						'openPadding' => 1,
						'paddingType' => 'global',
						'unit' => 'px',
						'global' => (object) ['md' => 30],
					],
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-3 .roobely-post-list-wrapper .roobely-post-list-content'
						],
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 2],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-grid-view.roobely-postgrid-style-3 .roobely-post-grid-wrapper .roobely-post-grid-content'
						]
					]
				),
				'stackBoxShadow' => array(
					'type' => 'object',
					'default' => (object) array(
						'blur' => 28,
						'color' => "rgba(0,0,0,0.15)",
						'horizontal' => 0,
						'inset' => 0,
						'openShadow' => true,
						'spread' => -20,
						'vertical' => 34
					),
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 1],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-3 .roobely-post-list-wrapper .roobely-post-list-content'
						],
						(object) [
							'condition' => [
								(object) ['key' => 'layout', 'relation' => '==', 'value' => 2],
								(object) ['key' => 'style', 'relation' => '==', 'value' => 3]
							],
							'selector' => '{{ROOBELY}} .roobely-post-grid-view.roobely-postgrid-style-3 .roobely-post-grid-content'
						]
					]
				),

				//typography
				'titleTypography' => array(
					'type' => 'object',
					'default' => (object) [
						'openTypography' => 1,
						'family' => "Roboto",
						'type' => "sans-serif",
						'size' => (object) ['md' => 32, 'unit' => 'px'],
					],
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showTitle', 'relation' => '==', 'value' => true]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-title'
					]]
				),
				'metaTypography' => array(
					'type' => 'object',
					'default' => (object) [
						'openTypography' => 1,
						'family' => "Roboto",
						'type' => "sans-serif",
						'size' => (object) ['md' => 12, 'unit' => 'px'],
					],
					'condition' => [
						(object) ['key' => 'showAuthor', 'relation' => '==', 'value' => true],
						(object) ['key' => 'showDates', 'relation' => '==', 'value' => true],
						(object) ['key' => 'showComment', 'relation' => '==', 'value' => true]
					],
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-meta']]
				),
				'excerptTypography' => array(
					'type' => 'object',
					'default' => (object) [
						'openTypography' => 1,
						'family' => "Roboto",
						'type' => "sans-serif",
						'size' => (object) ['md' => 16, 'unit' => 'px'],
					],
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showExcerpt', 'relation' => '==', 'value' => true]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-intro, {{ROOBELY}} .roobely-postgrid-intro p'
					]]
				),
				'categoryTypography' => array(
					'type' => 'object',
					'default' => (object) [
						'openTypography' => 1,
						'family' => "Roboto",
						'type' => "sans-serif",
						'size' => (object) ['md' => 12, 'unit' => 'px'], 'spacing' => (object) ['md' => 1.1, 'unit' => 'px'], 'transform' => 'uppercase'
					],
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '!=', 'value' => 'none']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a'
					]]
				),

				//image
				'showImages' => array(
					'type' => 'boolean',
					'default' => true
				),
				'enableFixedHeight' => array(
					'type' => 'boolean',
					'default' => true
				),
				'fixedHeight' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-post-image{object-fit: cover;height: {{fixedHeight}};}']]
				),
				'imgSize' => array(
					'type'    => 'string',
					'default' => 'large',
				),
				'imageRadius' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openBorderRadius' => true,
						'radiusType' => 'global',
						'global' => (object) array(
							'md' => 10,
						),
					),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-post-img']]
				),
				'imageAnimation' => array(
					'type' => 'string',
					'default' => 'zoom-out'
				),

				//readmore link
				'buttonText' => array(
					'type' => 'string',
					'default' => 'Read More'
				),
				'readmoreStyle' => array(
					'type' => 'string',
					'default' => 'fill'
				),
				'readmoreSize' => array(
					'type' => 'string',
					'default' => 'small'
				),
				'readmoreCustomSize' => array(
					'type' => 'object',
					'default' => (object) [
						'openPadding' => 1,
						'paddingType' => 'custom',
						'unit' => 'px',
						'custom' => (object) ['md' => '5 10 5 10'],
					],
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill'],
							(object) ['key' => 'readmoreSize', 'relation' => '==', 'value' => 'custom']
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn-wrapper .roobely-postgrid-btn.roobely-button-fill.is-custom'
					]]
				),

				'readmoreTypography' => array(
					'type' => 'object',
					'default' => (object) [
						'openTypography' => 1,
						'family' => "Roboto",
						'type' => "sans-serif",
						'size' => (object) ['md' => 14, 'unit' => 'px'],
					],
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showTitle', 'relation' => '==', 'value' => true]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn'
					]]
				),
				'readmoreColor' => array(
					'type'    => 'string',
					'default' => '#fff',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'showReadMore', 'relation' => '==', 'value' => true],
							(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill']
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid a.roobely-postgrid-btn {color: {{readmoreColor}};}'
					]]

				),
				'readmoreColor2' => array(
					'type'    => 'string',
					'default' => '#2184F9',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'showReadMore', 'relation' => '==', 'value' => true],
							(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'outline']
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid a.roobely-postgrid-btn {color: {{readmoreColor2}};}'
					]]

				),
				'readmoreHoverColor' => array(
					'type'    => 'string',
					'default' => '',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showReadMore', 'relation' => '==', 'value' => true]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid a.roobely-postgrid-btn:hover {color: {{readmoreHoverColor}};}'
					]]

				),
				'readmoreBg' => array(
					'type' => 'object',
					'default' => (object) array(
						'openColor' => 1,
						'type' => 'color',
						'color' => '#2184F9',
						'gradient' => (object) [
							'color1' => '#16d03e',
							'color2' => '#1f91f3',
							'direction' => 45,
							'start' => 0,
							'stop' => 100,
							'type' => 'linear'
						],
					),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn'
					]]
				),
				'readmoreHoverBg' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn:hover'
					]]
				),
				'readmoreBorder' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn'
					]]
				),
				'readmoreBorderRadius' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openBorderRadius' => true,
						'radiusType' => 'global',
						'global' => (object) array(
							'md' => 2,
						),
					),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn'
					]]
				),
				'readmoreBoxShadow' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'readmoreStyle', 'relation' => '==', 'value' => 'fill']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-postgrid-btn'
					]]
				),

				//color
				'categoryPadding' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openPadding' => true,
						'paddingType' => 'custom',
						'custom' => (object) array(
							'md' => '4 8 4 8',
						),
					),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'badge']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a'
					]]
				),
				'contentPadding' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-post-grid-content,{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-post-list-content']]
				),
				'categoryRadius' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openBorderRadius' => true,
						'radiusType' => 'global',
						'global' => (object) array(
							'md' => 2,
						),
					),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-category a']]
				),
				'titleColor' => array(
					'type'    => 'string',
					'default' => '#1b1b1b',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '!=', 'value' => 4],
							(object) ['key' => 'showTitle', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-title a {color: {{titleColor}};}'
					]]
				),
				'titleOverlayColor' => array(
					'type'    => 'string',
					'default' => '#fff',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '==', 'value' => 4],
							(object) ['key' => 'showTitle', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-title a {color: {{titleOverlayColor}};}'
					]]
				),
				'titleHoverColor' => array(
					'type'    => 'string',
					'default' => '#FF0096',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showTitle', 'relation' => '==', 'value' => true]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-title a:hover {color: {{titleHoverColor}};}'
					]]
				),
				'categoryColor' => array(
					'type'    => 'string',
					'default' => '#FF0096',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'default']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a {color: {{categoryColor}};}'
					]]
				),
				'categoryColor2' => array(
					'type'    => 'string',
					'default' => '#fff',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'badge']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a {color: {{categoryColor2}};}'
					]]
				),
				'categoryHoverColor' => array(
					'type'    => 'string',
					'default' => '#FF0096',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'default']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a:hover {color: {{categoryHoverColor}};}'
					]]
				),
				'categoryBackground' => array(
					'type'    => 'string',
					'default' => '#FF0096',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'badge']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a {background: {{categoryBackground}};}'
					]]
				),
				'categoryHoverBackground' => array(
					'type'    => 'string',
					'default' => '#e00e89',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'badge']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a:hover {background: {{categoryHoverBackground}};}'
					]]
				),

				'categoryHoverColor2' => array(
					'type'    => 'string',
					'default' => '#fff',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'badge']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category a:hover {color: {{categoryHoverColor2}};}'
					]]
				),
				'metaColor' => array(
					'type'    => 'string',
					'default' => '#9B9B9B',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '!=', 'value' => 4]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-meta a {color: {{metaColor}};} {{ROOBELY}} .roobely-postgrid-meta {color: {{metaColor}};} {{ROOBELY}} .roobely-postgrid-meta span:before {background: {{metaColor}};}'
					]]
				),
				'metaOverlayColor' => array(
					'type'    => 'string',
					'default' => '#fff',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '==', 'value' => 4]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-meta a {color: {{metaOverlayColor}};} {{ROOBELY}} .roobely-postgrid-meta {color: {{metaOverlayColor}};} {{ROOBELY}} .roobely-postgrid-meta span:before {background: {{metaOverlayColor}};}'
					]]
				),
				'excerptColor' => array(
					'type'    => 'string',
					'default' => '#9B9B9B',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '!=', 'value' => 4],
							(object) ['key' => 'showExcerpt', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-intro {color: {{excerptColor}};}'
					]]
				),
				'excerptColor2' => array(
					'type'    => 'string',
					'default' => '#fff',
					'style' => [(object) [
						'condition' => [
							(object) ['key' => 'style', 'relation' => '==', 'value' => 4],
							(object) ['key' => 'showExcerpt', 'relation' => '==', 'value' => true]
						],
						'selector' => '{{ROOBELY}} .roobely-postgrid-intro {color: {{excerptColor2}};}'
					]]
				),

				//design
				'spacer' => 	array(
					'type' => 'object',
					'default' => (object) array(
						'spaceTop' => (object) ['md' => '10', 	'unit' => "px"],
						'spaceBottom' => (object) ['md' => '10', 'unit' => "px"],
					),
					'style' => [(object) ['selector' => '{{ROOBELY}}']]
				),
				'contentPosition' =>  array(
					'type' => 'string',
					'default' => 'center',
				),
				'girdContentPosition' =>  array(
					'type' => 'string',
					'default' => 'center',
				),
				'color' => array(
					'type'    => 'string',
					'default' => '',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 1]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid .roobely-post-list-content {color: {{color}};}'
					]]
				),
				'bgColor' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 1]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper'
					]]
				),
				'border' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 1]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper'
					]]
				),
				'borderRadius' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 1]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper'
					]]
				),
				'padding' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 1]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper'
					]]
				),
				'boxShadow' => array(
					'type' => 'object',
					'default' => (object) array(),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 1]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-wrapper'
					]]
				),

				//overlay
				'overlayBg' => array(
					'type' => 'object',
					'default' => (object) [
						'openColor' => 1,
						'type' => 'color',
						'color' => '#101a3b',
						'gradient' => (object) [
							'color1' => '#071b0b',
							'color2' => '#101a3b',
							'direction' => 45,
							'start' => 0,
							'stop' => 100,
							'type' => 'linear'
						],
					],
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 4]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-style-4:before'
					]]
				),
				'overlayHoverBg' => array(
					'type' => 'object',
					'default' => (object) [
						'openColor' => 1,
						'type' => 'color',
						'color' => '#4c4e54',
						'gradient' => (object) [
							'color1' => '#4c4e54',
							'color2' => '#071b0b',
							'direction' => 45,
							'start' => 0,
							'stop' => 100,
							'type' => 'linear'
						],
					],
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 4]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-style-4:hover:before'
					]]
				),
				'overlayBorderRadius' => array(
					'type' => 'object',
					'default' => (object) array(
						'unit' => 'px',
						'openBorderRadius' => true,
						'radiusType' => 'global',
						'global' => (object) array(
							'md' => 20,
						),
					),
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 4]],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-4'
						]
					]
				),
				'overlaySpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 30,
						'unit' => 'px'
					),
					'style' => [
						(object) [
							'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 4]],
							'selector' => '{{ROOBELY}} .roobely-post-list-view.roobely-postgrid-style-4:not(:last-child) {margin-bottom: {{overlaySpace}};}'
						]
					]
				),
				'overlayHeight' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 300,
						'unit' => 'px'
					),
					'style' => [
						(object) [
							'condition' => [
								(object) ['key' => 'style', 'relation' => '==', 'value' => 4]
							],
							'selector' => '{{ROOBELY}} .roobely-postgrid-style-4 {height: {{overlayHeight}};}'
						]
					]
				),
				'overlayBlend' => array(
					'type'    => 'string',
					'default' => '',
					'style' => [(object) [
						'condition' => [(object) ['key' => 'style', 'relation' => '==', 'value' => 4]],
						'selector' => '{{ROOBELY}} .roobely-postgrid.roobely-post-list-view.roobely-postgrid-style-4:before {mix-blend-mode: {{overlayBlend}};}'
					]]
				),
				//Spacing
				'columnGap' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 30,
						'unit' => 'px'
					),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'layout', 'relation' => '==', 'value' => 2]],
						'selector' => '{{ROOBELY}} .roobely-postgrid-column {grid-column-gap: {{columnGap}};}, {{ROOBELY}} .roobely-postgrid-column {grid-row-gap: {{columnGap}};}'
					]]
				),
				'titleSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 10,
						'unit' => 'px'
					),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-title {padding-bottom: {{titleSpace}};}']]
				),
				'categorySpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 5,
						'unit' => 'px'
					),
					'style' => [(object) [
						'condition' => [(object) ['key' => 'showCategory', 'relation' => '==', 'value' => 'default']],
						'selector' => '{{ROOBELY}} .roobely-postgrid-category {display:inline-block;padding-bottom: {{categorySpace}};}'
					]]
				),
				'metaSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 10,
						'unit' => 'px'
					),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-meta {padding-bottom: {{metaSpace}};}']]
				),
				'excerptSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 10,
						'unit' => 'px'
					),
					'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-intro {padding-bottom: {{excerptSpace}};}']]
				),
				'postSpace' => array(
					'type' => 'object',
					'default' => (object) array(
						'md' => 10,
						'unit' => 'px'
					),
					// 'style' => [(object) ['selector' => '{{ROOBELY}} .roobely-postgrid-wrapper .roobely-postgrid']]
				),
				'interaction' => array(
					'type' => 'object',
					'default' => (object) array(),
				),
				'animation' => array(
					'type' => 'object',
					'default' => (object) array(),
				),
				'globalZindex' => array(
					'type' => 'string',
					'default' => '0',
					'style' => [(object) ['selector' => '{{ROOBELY}} {z-index:{{globalZindex}};}']]
				),
				'hideDesktop' => array(
					'type' => 'boolean',
					'default' => false,
					'style' => [(object) ['selector' => '{{ROOBELY}}{display:none;}']]
				),
				'hideTablet' => array(
					'type' => 'boolean',
					'default' => false,
					'style' => [(object) ['selector' => '{{ROOBELY}}{display:none;}']]
				),
				'hideMobile' => array(
					'type' => 'boolean',
					'default' => false,
					'style' => [(object) ['selector' => '{{ROOBELY}}{display:none;}']]
				),
				// 'showContextMenu' => array(
				// 	'type' => 'boolean',
				// 	'default' => true
				// ),
			),
			'render_callback' => 'roobely_render_block_postgrid'
		)
	);
}

/**
 * Generate pagination bar with proper escaping
 */
function roobely_pagination_bar($max_pages, $current_page)
{
    if ($max_pages > 1) {
        $big = 9999999;
        return paginate_links(array(
            'base' => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
            'format'        => '?paged=%#%',
            'current' => $current_page,
            'total' => $max_pages,
            /* translators: 1: icon HTML (left angle bracket) */
            'prev_text'          => sprintf(__('%1$s Prev', 'roobely'), "<span class='fas fa-angle-left'></span>"),
            /* translators: 1: icon HTML (right angle bracket) */
            'next_text'          => sprintf(__('Next %1$s', 'roobely'), "<span class='fas fa-angle-right'></span>"),
        ));
    }
}

/**
 * Render callback for post grid block with proper escaping
 */
/**
 * Truncate the current post's excerpt to a maximum word count.
 *
 * Declared at the top level (not inside roobely_render_block_postgrid())
 * so it is only ever defined once per request, even when the Post Grid
 * block is rendered multiple times on the same page.
 *
 * @since 1.1.0
 */
function roobely_excerpt_max_charlength($limit)
{
    $excerpt = get_the_excerpt();
    if (str_word_count($excerpt, 0) > $limit) {
        $words = str_word_count($excerpt, 2);
        $pos = array_keys($words);
        if (isset($pos[$limit])) {
            $text = substr($excerpt, 0, $pos[$limit]);
            return $text; // Will be escaped by caller
        }
    }
    return $excerpt; // Will be escaped by caller
}

function roobely_render_block_postgrid($att)
{
    $enablePagination   = isset($att['enablePagination']) ? (bool) $att['enablePagination'] : false;
    $level              = isset($att['level']) ? absint($att['level']) : 3;
    $layout             = isset($att['layout']) ? absint($att['layout']) : 3;
    $uniqueId           = isset($att['uniqueId']) ? sanitize_text_field($att['uniqueId']) : '';
    $className          = isset($att['className']) ? sanitize_text_field($att['className']) : '';
    $style              = isset($att['style']) ? absint($att['style']) : 3;
    $column             = isset($att['column']) ? (array) $att['column'] : 3;
    $numbers            = isset($att['postsToShow']) ? absint($att['postsToShow']) : 3;
    $limit              = isset($att['excerptLimit']) ? absint($att['excerptLimit']) : 3;
    $showCategory       = isset($att['showCategory']) ? sanitize_text_field($att['showCategory']) : 'default';
    $categoryPosition   = isset($att['categoryPosition']) ? sanitize_text_field($att['categoryPosition']) : 'leftTop';
    $contentPosition    = isset($att['contentPosition']) ? sanitize_text_field($att['contentPosition']) : 'center';
    $girdContentPosition = isset($att['girdContentPosition']) ? sanitize_text_field($att['girdContentPosition']) : 'center';
    $showTitle          = isset($att['showTitle']) ? (bool) $att['showTitle'] : true;
    $showAuthor         = isset($att['showAuthor']) ? (bool) $att['showAuthor'] : true;
    $showDates          = isset($att['showDates']) ? (bool) $att['showDates'] : true;
    $showComment        = isset($att['showComment']) ? (bool) $att['showComment'] : true;
    $showExcerpt        = isset($att['showExcerpt']) ? (bool) $att['showExcerpt'] : true;
    $showReadMore       = isset($att['showReadMore']) ? (bool) $att['showReadMore'] : true;
    $titlePosition      = isset($att['titlePosition']) ? (bool) $att['titlePosition'] : true;
    $buttonText         = isset($att['buttonText']) ? sanitize_text_field($att['buttonText']) : 'Read More';
    $readmoreSize       = isset($att['readmoreSize']) ? sanitize_text_field($att['readmoreSize']) : 'small';
    $readmoreStyle      = isset($att['readmoreStyle']) ? sanitize_text_field($att['readmoreStyle']) : 'fill';
    $showImages         = isset($att['showImages']) ? (bool) $att['showImages'] : true;
    $imgSize            = isset($att['imgSize']) ? sanitize_text_field($att['imgSize']) : 'large';
    $showBadge          = isset($att['showBadge']) ? (bool) $att['showBadge'] : true;
    $order              = isset($att['order']) ? sanitize_text_field($att['order']) : 'DESC';
    $imageAnimation     = isset($att['imageAnimation']) ? sanitize_text_field($att['imageAnimation']) : '';
    $orderBy            = isset($att['orderBy']) ? sanitize_text_field($att['orderBy']) : 'date';
    $categories         = isset($att['categories']) ? (array) $att['categories'] : array();
    $postType           = isset($att['postType']) ? sanitize_text_field($att['postType']) : 'post';
    $tags               = isset($att['tags']) ? (array) $att['tags'] : array();
    $taxonomy           = isset($att['taxonomy']) ? sanitize_text_field($att['taxonomy']) : 'categories';
    $taxonomyType       = isset($att['taxonomyType']) ? sanitize_text_field($att['taxonomyType']) : 'category';
    $customTaxonomies   = isset($att['customTaxonomies']) ? (array) $att['customTaxonomies'] : array();
    
    // Validate heading level (h1-h6 only)
    $allowed_heading_levels = array(1, 2, 3, 4, 5, 6);
    if (!in_array($level, $allowed_heading_levels)) {
        $level = 2;
    }
    $title_tag = "h{$level}";

    $interaction = '';
    if (isset($att['interaction'])) {
        if (!empty((array) $att['interaction'])) {
            if (isset($att['interaction']['while_scroll_into_view']['enable']) && $att['interaction']['while_scroll_into_view']['enable']) {
                $interaction = 'roobely-block-interaction';
            }
            if (isset($att['interaction']['mouse_movement']['enable']) && $att['interaction']['mouse_movement']['enable']) {
                $interaction = 'roobely-block-interaction';
            }
        }
    }

    $paged = 1;
    if (!empty(get_query_var('page')) || !empty(get_query_var('paged'))) {
        $paged = is_front_page() ? get_query_var('page') : get_query_var('paged');
    }

    $args = array(
        'post_type'         => $postType,
        'posts_per_page'    => $numbers,
        'order'             => $order,
        'orderby'           => $orderBy,
        'status'            => 'publish',
        'paged'             => $paged
    );

    $active_taxonomy_array = $taxonomy == 'categories' ? $categories : $tags;
    $active_taxonomy_name  = $taxonomy == 'categories' ? 'category__in' : 'tag__in';

    if ('post' === $postType) {
        if (is_array($active_taxonomy_array) && count($active_taxonomy_array) > 0) {
            $args[$active_taxonomy_name] = array_column($active_taxonomy_array, 'value');
        }
    } else {
        if (is_array($customTaxonomies) && count($customTaxonomies) > 0) {
            $custom_tax_query = array(
                'taxonomy' => $taxonomyType,
                'terms'    => array_column($customTaxonomies, 'value'),
                'field'    => 'term_id',
            );
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required for building block rendering layouts dynamically based on category selection.
            $args['tax_query'] = array($custom_tax_query);
        }

    }

    $query = new WP_Query($args);

    # The Loop.
    $html = '';

    // Column classes
    if ($layout == 2) {
        $col_md = isset($column['md']) ? absint($column['md']) : 3;
        $col_sm = isset($column['sm']) ? absint($column['sm']) : 2;
        $col_xs = isset($column['xs']) ? absint($column['xs']) : 1;
        $col = ' roobely-postgrid-column roobely-postgrid-column-md' . $col_md . ' roobely-postgrid-column-sm' . $col_sm . ' roobely-postgrid-column-xs' . $col_xs;
    } else {
        $col = "";
    }
    
    $class = 'wp-block-roobely-postgrid roobely-block-' . esc_attr($uniqueId);
    if (isset($att['align'])) {
        $class .= ' align' . esc_attr($att['align']);
    }
    if (!empty($className)) {
        $class .= ' ' . esc_attr($className);
    }

    if ($query->have_posts()) {
        $html .= '<div class="' . esc_attr($class) . '">';
        $html .= '<div class="roobely-postgrid-wrapper ' . esc_attr($interaction) . ' roobely-postgrid-layout-' . esc_attr($layout) . esc_attr($col) . '">';
        
        while ($query->have_posts()) {
            $query->the_post();
            $id = get_post_thumbnail_id();
            $src = has_post_thumbnail(get_the_ID()) ? esc_url(get_the_post_thumbnail_url(get_the_ID(), $imgSize)) : '';
            
            $image_alt = get_post_meta(get_post_thumbnail_id(), '_wp_attachment_image_alt', true);
            $image_alt = !empty($image_alt) ? esc_attr($image_alt) : esc_attr(get_the_title());
            $image = !empty($src) ? '<img class="roobely-post-image" src="' . $src . '" alt="' . $image_alt . '" loading="lazy"/>' : '';

            // Escaped title with wp_kses_post for the anchor tag
            $title = '<' . $title_tag . ' class="roobely-postgrid-title"><a href="' . esc_url(get_the_permalink()) . '">' . esc_html(get_the_title()) . '</a></' . $title_tag . '>';
            
            // Escaped category with wp_kses_post for HTML content
            if ('post' === $postType) {
                $category_list = get_the_category_list(' ');
                $category = '<span class="roobely-postgrid-category">' . wp_kses_post($category_list) . '</span>';
            } else {
                $term_list = get_the_term_list(get_the_ID(), $taxonomyType, '', ' ', '');
                $category = '<span class="roobely-postgrid-category">' . wp_kses_post($term_list) . '</span>';
            }
            
            // Escaped meta with wp_kses_post for author link
            $meta = '';
            if ($showAuthor) {
                $author_link = get_the_author_posts_link();
                $meta .= '<span><i class="fas fa-user"></i> ' . __('By ', 'roobely') . wp_kses_post($author_link) . '</span>';
            }
            if ($showDates) {
                $meta .= '<span><i class="far fa-calendar-alt"></i> ' . esc_html(get_the_date()) . '</span>';
            }
            if ($showComment) {
                $comments_number = get_comments_number();
                $meta .= '<span><i class="fas fa-comment"></i> ' . esc_html($comments_number) . '</span>';
            }

            // Escaped button with esc_url and esc_html
            $btn = '<div class="roobely-postgrid-btn-wrapper"><a class="roobely-postgrid-btn roobely-button-' . esc_attr($readmoreStyle) . ' is-' . esc_attr($readmoreSize) . '" href="' . esc_url(get_the_permalink()) . '">' . esc_html($buttonText) . '</a></div>';

            // Escaped excerpt
            $excerpt_content = roobely_excerpt_max_charlength($limit);
            $excerpt = '<div class="roobely-postgrid-intro">' . esc_html($excerpt_content) . '</div>';

            if ($layout === 1) {
                $html .= '<div class="roobely-postgrid roobely-post-list-view roobely-postgrid-style-' . esc_attr($style) . '">';
                $html .= '<div class="roobely-post-list-wrapper roobely-post-list-' . esc_attr(($layout == 2 && $style === 3) ? $contentPosition : $girdContentPosition) . '">';
                
                if ($showImages && !empty($src)) {
                    if ($showCategory == 'badge' && $style == 4) {
                        $html .= '<div class="roobely-postgrid-cat-position roobely-postgrid-cat-position-' . esc_attr($categoryPosition) . '">';
                        $html .= $category;
                        $html .= '</div>';
                    }
                    $html .= '<div class="roobely-post-list-img roobely-post-img roobely-post-img-' . esc_attr($imageAnimation) . '">';
                    $html .= '<a href="' . esc_url(get_the_permalink()) . '">';
                    $html .= $image;
                    $html .= '</a>';
                    if ($showCategory == 'badge' && $style != 4) {
                        $html .= '<div class="roobely-postgrid-cat-position roobely-postgrid-cat-position-' . esc_attr($categoryPosition) . '">';
                        $html .= $category;
                        $html .= '</div>';
                    }
                    $html .= '</div>';
                }
                
                $html .= '<div class="roobely-post-list-content">';
                if ($showCategory == 'default') {
                    $html .= $category;
                }
                if ($showTitle && $titlePosition) {
                    $html .= $title;
                }
                if ($showAuthor || $showDates || $showComment) {
                    $html .= '<div class="roobely-postgrid-meta">' . $meta . '</div>';
                }
                if ($showTitle && !$titlePosition) {
                    $html .= $title;
                }
                if ($showExcerpt) {
                    $html .= $excerpt;
                }
                if ($showReadMore) {
                    $html .= $btn;
                }
                $html .= '</div>';
                $html .= '</div>';
                $html .= '</div>';
            }
            
            if ($layout === 2) {
                $html .= '<div class="roobely-postgrid roobely-post-grid-view roobely-postgrid-style-' . esc_attr($style) . '">';
                $html .= '<div class="roobely-post-grid-wrapper roobely-post-grid-' . esc_attr(($layout == 2 && $style === 3) ? $contentPosition : $girdContentPosition) . '">';
                
                if ($showImages && !empty($src)) {
                    $html .= '<div class="roobely-post-grid-img roobely-post-img roobely-post-img-' . esc_attr($imageAnimation) . '">';
                    $html .= '<a href="' . esc_url(get_the_permalink()) . '">';
                    $html .= $image;
                    $html .= '</a>';
                    if ($showCategory == 'badge' && $style != 4) {
                        $html .= '<div class="roobely-postgrid-cat-position roobely-postgrid-cat-position-' . esc_attr($categoryPosition) . '">';
                        $html .= $category;
                        $html .= '</div>';
                    }
                    $html .= '</div>';
                }
                
                $html .= '<div class="roobely-post-grid-content">';
                if ($showCategory == 'default') {
                    $html .= $category;
                }
                if ($showCategory == 'badge' && $style == 4) {
                    $html .= '<div class="roobely-postgrid-cat-position roobely-postgrid-cat-position-' . esc_attr($categoryPosition) . '">';
                    $html .= $category;
                    $html .= '</div>';
                }
                if ($showTitle && $titlePosition) {
                    $html .= $title;
                }
                if ($showAuthor || $showDates || $showComment) {
                    $html .= '<div class="roobely-postgrid-meta">' . $meta . '</div>';
                }
                if ($showTitle && !$titlePosition) {
                    $html .= $title;
                }
                if ($showExcerpt) {
                    $html .= $excerpt;
                }
                if ($showReadMore) {
                    $html .= $btn;
                }
                $html .= '</div>';
                $html .= '</div>';
                $html .= '</div>';
            }
        }
        
        $html .= '</div>';
        if (true === $enablePagination) {
            // wp_kses_post allows the pagination HTML with the icons
            $pagination = roobely_pagination_bar($query->max_num_pages, $paged);
            $html .= '<div class="roobely-postgrid-pagination">' . wp_kses_post($pagination) . '</div>';
        }
        $html .= '</div>';
        wp_reset_postdata();
    }
    
    // Final output with wp_kses_post for allowed HTML
    return wp_kses_post($html);
}

if (!defined('ROOBELY_PRO_VERSION')) {
    add_action('init', 'roobely_register_block_postgrid', 100);
}
