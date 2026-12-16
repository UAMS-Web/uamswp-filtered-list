/**
 * Filtered List block: the editor.
 *
 * Written against the `wp` globals with createElement, not JSX, because the
 * plugin deploys from a branch with no build step. The block is dynamic, so
 * save() returns null and the preview comes from the server through
 * ServerSideRender, wrapped in Disabled so its buttons do not act in the editor.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;

	var settings = window.uamswpFilteredList || {};
	var tables = settings.tables || [];
	var styles = settings.styles || [ { value: 'cards', label: __( 'Cards with filters', 'uamswp-filtered-list' ) } ];
	var roles = settings.roles || [];
	var singleRoles = settings.singleRoles || [];
	var backgrounds = settings.backgrounds || [ { value: 'bg-auto', label: __( 'Auto', 'uamswp-filtered-list' ) } ];
	var widths = settings.widths || [ { value: 'wide', label: __( 'Wide (1020px)', 'uamswp-filtered-list' ) } ];

	/*
	 * The saved value when it is one of the offered choices, else the fallback the
	 * block renders with: a style, background or width no longer offered shows
	 * in the picker as what the page displays.
	 */
	function offered( value, choices, fallback ) {
		return choices.some( function ( choice ) {
			return choice.value === value;
		} )
			? value
			: fallback;
	}

	function tableOptions() {
		var options = [ { value: '', label: __( 'Choose a table', 'uamswp-filtered-list' ) } ];
		tables.forEach( function ( table ) {
			options.push( {
				value: table.id,
				/* translators: 1: table name, 2: table ID. */
				label: wp.i18n.sprintf( __( '%1$s (ID %2$s)', 'uamswp-filtered-list' ), table.name, table.id ),
			} );
		} );
		return options;
	}

	function TableAndStyle( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		return el(
			Fragment,
			null,
			el( components.SelectControl, {
				label: __( 'TablePress table', 'uamswp-filtered-list' ),
				help: __( 'Required. Any TablePress table with a header row. Set what each column does under Columns.', 'uamswp-filtered-list' ),
				value: attributes.tableId,
				options: tableOptions(),
				'aria-required': true,
				onChange: function ( value ) {
					setAttributes( { tableId: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( components.SelectControl, {
				label: __( 'Display style', 'uamswp-filtered-list' ),
				help:
					attributes.displayStyle === 'table'
						? __( 'In a narrow content column the table shows as stacked rows. Set the block to Wide or Full width for a side-by-side table.', 'uamswp-filtered-list' )
						: undefined,
				value: offered( attributes.displayStyle, styles, 'cards' ),
				options: styles,
				onChange: function ( value ) {
					setAttributes( { displayStyle: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} )
		);
	}


	/*
	 * The chosen table's columns, read from the plugin's REST route:
	 * { tableId, columns: [ { key, label, role } ], error }.
	 */
	function useTableColumns( tableId ) {
		var state = useState( { tableId: null, columns: [], error: '' } );
		var loaded = state[ 0 ];
		var setLoaded = state[ 1 ];

		useEffect(
			function () {
				var current = true;
				if ( ! tableId ) {
					return undefined;
				}
				wp.apiFetch( { path: '/uamswp-filtered-list/v1/tables/' + encodeURIComponent( tableId ) + '/columns' } ).then(
					function ( response ) {
						if ( current ) {
							setLoaded( { tableId: tableId, columns: response.columns || [], error: '' } );
						}
					},
					function ( error ) {
						if ( current ) {
							setLoaded( { tableId: tableId, columns: [], error: ( error && error.message ) || __( 'The columns could not be loaded.', 'uamswp-filtered-list' ) } );
						}
					}
				);
				return function () {
					current = false;
				};
			},
			[ tableId ]
		);

		return loaded;
	}

	/*
	 * The role each column has on the page, keyed by column key. This follows
	 * ItemParser::columns(), so a picker never shows a role the page does not use:
	 * a role only one column may hold goes to the first column an editor gave it,
	 * else to the first column that suggests it, and any other column is a fact.
	 */
	function resolveRoles( columns, chosen ) {
		var holders = {};
		var resolved = {};

		function pick( column ) {
			return roles.some( function ( role ) {
				return role.value === chosen[ column.key ];
			} )
				? chosen[ column.key ]
				: null;
		}

		function claim( role, column ) {
			if ( role && ! holders[ role ] ) {
				holders[ role ] = column.key;
			}
		}

		columns.forEach( function ( column ) {
			claim( pick( column ), column );
		} );
		columns.forEach( function ( column ) {
			var role = pick( column ) || column.role;
			claim( role, column );
			resolved[ column.key ] = singleRoles.indexOf( role ) !== -1 && holders[ role ] !== column.key ? 'fact' : role;
		} );

		return resolved;
	}

	/*
	 * The saved roles after an editor gives a column a role. A role only one column
	 * may hold moves here from the column an editor gave it before. The choice is
	 * saved only when the column would not get that role anyway.
	 */
	function chooseRole( columns, chosen, key, value ) {
		var next = {};

		Object.keys( chosen ).forEach( function ( other ) {
			if ( other !== key && ( chosen[ other ] !== value || singleRoles.indexOf( value ) === -1 ) ) {
				next[ other ] = chosen[ other ];
			}
		} );
		if ( resolveRoles( columns, next )[ key ] !== value ) {
			next[ key ] = value;
		}

		return next;
	}

	function isBlank( value ) {
		return '' === ( value || '' ).trim();
	}

	/*
	 * What the block still needs before the page can be published, in the words of the
	 * settings. Each one leaves visitors without the list, its heading or its
	 * button. While the columns are loading, or when they could not be read, there
	 * is no telling whether one holds the names, so nothing is asked for.
	 */
	function missingSettings( attributes, loaded ) {
		var missing = [];
		var tableExists = tables.some( function ( table ) {
			return table.id === attributes.tableId;
		} );

		if ( ! tableExists ) {
			missing.push( __( 'a TablePress table', 'uamswp-filtered-list' ) );
		} else if ( loaded.tableId === attributes.tableId && ! loaded.error ) {
			var resolved = resolveRoles( loaded.columns, attributes.columns || {} );
			var hasName = loaded.columns.some( function ( column ) {
				return resolved[ column.key ] === 'name';
			} );
			if ( ! hasName ) {
				missing.push( __( 'a column with the Name role', 'uamswp-filtered-list' ) );
			}
		}
		if ( isBlank( attributes.heading ) ) {
			missing.push( __( 'a heading', 'uamswp-filtered-list' ) );
		}
		if ( attributes.showMore && isBlank( attributes.moreText ) ) {
			missing.push( __( 'the button text of the link to more', 'uamswp-filtered-list' ) );
		}
		if ( attributes.showMore && isBlank( attributes.moreUrl ) ) {
			missing.push( __( 'the button URL of the link to more', 'uamswp-filtered-list' ) );
		}

		return missing;
	}

	/*
	 * Lock saving while a required setting is missing, with a notice that lists what
	 * the block needs. Only the post editor has the lock; elsewhere this does
	 * nothing. WordPress's lock stops publishing, updating and the keyboard
	 * shortcut, but its Save draft button ignores the lock, so a draft still saves.
	 */
	function useSaveLock( clientId, missing ) {
		var key = 'uamswp-filtered-list-' + clientId;
		var message = missing.length
			? /* translators: %s: what is missing, such as "a TablePress table, a heading". */
			  wp.i18n.sprintf( __( 'The Filtered List block needs: %s. The page cannot be published or updated until then.', 'uamswp-filtered-list' ), missing.join( ', ' ) )
			: '';

		function unlock() {
			var editor = wp.data.dispatch( 'core/editor' );
			if ( editor && editor.unlockPostSaving ) {
				editor.unlockPostSaving( key );
				wp.data.dispatch( 'core/notices' ).removeNotice( key );
			}
		}

		useEffect(
			function () {
				var editor = wp.data.dispatch( 'core/editor' );
				if ( ! message || ! editor || ! editor.lockPostSaving ) {
					return undefined;
				}
				editor.lockPostSaving( key );
				wp.data.dispatch( 'core/notices' ).createNotice( 'warning', message, {
					id: key,
					isDismissible: false,
					actions: [
						{
							label: __( 'Go to the block', 'uamswp-filtered-list' ),
							onClick: function () {
								wp.data.dispatch( 'core/block-editor' ).selectBlock( clientId );
							},
						},
					],
				} );
				// Runs when the message changes and when the block is removed.
				return unlock;
			},
			[ message ]
		);
	}

	/*
	 * The Columns panel: every column of the chosen table, read from the plugin's
	 * REST route, with a role picker for each one. A column keeps its suggested
	 * role until it is changed here; only changed roles are saved in the block.
	 */
	function ColumnsPanel( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var loaded = props.loaded;

		if ( loaded.tableId !== attributes.tableId ) {
			return el( components.Spinner );
		}
		if ( loaded.error ) {
			return el( components.Notice, { status: 'error', isDismissible: false }, loaded.error );
		}

		var chosen = attributes.columns || {};
		var resolved = resolveRoles( loaded.columns, chosen );
		var hasOption = false;
		var fields = loaded.columns.map( function ( column ) {
			var role = resolved[ column.key ];
			if ( role === 'option' ) {
				hasOption = true;
			}
			return el( components.SelectControl, {
				key: column.key,
				label: column.label,
				value: role,
				options: roles,
				onChange: function ( value ) {
					setAttributes( { columns: chooseRole( loaded.columns, chosen, column.key, value ) } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );
		} );

		return el(
			Fragment,
			null,
			el( 'p', null, __( 'Choose what each column of the table does. One column needs the Name role. Filters build their choices from the values in the column.', 'uamswp-filtered-list' ) ),
			el( 'div', { className: 'uamswp-fl-editor-columns' }, fields ),
			hasOption
				? el( components.TextControl, {
						label: __( 'Yes/no options group name', 'uamswp-filtered-list' ),
						help: __( 'The filter heading and card label for the yes/no columns. Leave blank for "Options".', 'uamswp-filtered-list' ),
						value: attributes.optionsLabel,
						onChange: function ( value ) {
							setAttributes( { optionsLabel: value } );
						},
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
				  } )
				: null
		);
	}

	function HeadingPanel( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var description = attributes.description || '';

		return el(
			components.PanelBody,
			{ title: __( 'Heading and filters', 'uamswp-filtered-list' ) },
			el( components.TextControl, {
				label: __( 'One item is a', 'uamswp-filtered-list' ),
				help: __( 'What one row of the table is, in lower case: "program", "medication", "provider".', 'uamswp-filtered-list' ),
				value: attributes.itemSingular,
				onChange: function ( value ) {
					setAttributes( { itemSingular: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( components.TextControl, {
				label: __( 'Several items are', 'uamswp-filtered-list' ),
				help: __( 'The plural: "programs", "medications", "providers". Visitors see it in "Search programs" and "Showing 4 of 37 programs". With either box empty, the block says "item" and "items".', 'uamswp-filtered-list' ),
				value: attributes.itemPlural,
				onChange: function ( value ) {
					setAttributes( { itemPlural: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( components.TextControl, {
				label: __( 'Heading', 'uamswp-filtered-list' ),
				help: __( 'Required. Like every UAMS block, the block starts with this heading. Capitalize it as a composition title in AP style.', 'uamswp-filtered-list' ),
				value: attributes.heading,
				'aria-required': true,
				onChange: function ( value ) {
					setAttributes( { heading: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			isBlank( attributes.heading )
				? el(
						components.Notice,
						{ status: 'warning', isDismissible: false },
						__( 'Add a heading. The page cannot be published or updated without one.', 'uamswp-filtered-list' )
				  )
				: null,
			2 !== attributes.headingLevel
				? el(
						components.Notice,
						{
							status: 'warning',
							isDismissible: false,
							actions: [
								{
									label: __( 'Use Heading 2', 'uamswp-filtered-list' ),
									onClick: function () {
										setAttributes( { headingLevel: 2 } );
									},
								},
							],
						},
						/* translators: %d: heading level, such as 3. */
						wp.i18n.sprintf( __( 'This heading is a Heading %d. UAMS blocks start with a Heading 2, and the setting for other levels has been removed.', 'uamswp-filtered-list' ), attributes.headingLevel )
				  )
				: null,
			el( components.ToggleControl, {
				label: __( 'Hide heading', 'uamswp-filtered-list' ),
				help: __( 'Screen readers and search engines still get the heading. Hiding it is strongly discouraged: the visible heading is where people scanning the page start reading.', 'uamswp-filtered-list' ),
				checked: attributes.hideHeading,
				onChange: function ( value ) {
					setAttributes( { hideHeading: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			el( components.TextareaControl, {
				label: __( 'Description', 'uamswp-filtered-list' ),
				/* translators: %d: number of characters used. */
				help: wp.i18n.sprintf( __( 'Optional. Shown under the heading. Up to 518 characters, 317 or fewer recommended (%d used).', 'uamswp-filtered-list' ), description.length ),
				value: description,
				maxLength: 518,
				rows: 3,
				onChange: function ( value ) {
					setAttributes( { description: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			el( components.ToggleControl, {
				label: __( 'Show search and filters', 'uamswp-filtered-list' ),
				checked: attributes.showFilters,
				onChange: function ( value ) {
					setAttributes( { showFilters: value } );
				},
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	function MorePanel( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		function field( key, label, help, type, required ) {
			return el( components.TextControl, {
				label: label,
				help: help,
				type: type || 'text',
				value: attributes[ key ],
				'aria-required': required ? true : undefined,
				onChange: function ( value ) {
					var update = {};
					update[ key ] = value;
					setAttributes( update );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );
		}

		return el(
			components.PanelBody,
			{ title: __( 'Link to more', 'uamswp-filtered-list' ), initialOpen: false },
			el( components.ToggleControl, {
				label: __( 'Include a link to more', 'uamswp-filtered-list' ),
				help: __( 'A button under the list, such as a link to a full catalog or a related page.', 'uamswp-filtered-list' ),
				checked: attributes.showMore,
				onChange: function ( value ) {
					setAttributes( { showMore: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			attributes.showMore
				? el(
						Fragment,
						null,
						field( 'moreIntro', __( 'Introduction', 'uamswp-filtered-list' ), __( 'Optional. A sentence above the button.', 'uamswp-filtered-list' ) ),
						field( 'moreText', __( 'Button text', 'uamswp-filtered-list' ), __( 'Required. Two to four words that say what to do, such as "Explore all programs" or "See the full formulary". Avoid "Click here" and "Learn more".', 'uamswp-filtered-list' ), 'text', true ),
						field( 'moreUrl', __( 'Button URL', 'uamswp-filtered-list' ), __( 'Required.', 'uamswp-filtered-list' ), 'url', true ),
						field( 'moreDescription', __( 'Link description', 'uamswp-filtered-list' ), __( 'Describes where the link goes, for screen readers. Make it unique on the page, and do not repeat the button text or a heading.', 'uamswp-filtered-list' ) ),
						isBlank( attributes.moreText ) || isBlank( attributes.moreUrl )
							? el(
									components.Notice,
									{ status: 'warning', isDismissible: false },
									__( 'Add the button text and URL, or turn off the link to more. The page cannot be published or updated without them.', 'uamswp-filtered-list' )
							  )
							: null
				  )
				: null
		);
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = blockEditor.useBlockProps();
		var loaded = useTableColumns( attributes.tableId );
		var editingMode = blockEditor.useBlockEditingMode();
		var isPreview = wp.data.useSelect( function ( select ) {
			return select( 'core/block-editor' ).getSettings().isPreviewMode;
		}, [] );
		// Ask only where the settings can be filled in: not without TablePress, not in a
		// preview of the block, and not inside a synced pattern, which is edited on its own.
		var canFillIn = settings.tablepressActive && ! isPreview && editingMode === 'default';

		var inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Source and style', 'uamswp-filtered-list' ) },
				el( TableAndStyle, props )
			),
			attributes.tableId
				? el(
						components.PanelBody,
						{ title: __( 'Columns', 'uamswp-filtered-list' ), initialOpen: false },
						el( ColumnsPanel, Object.assign( { loaded: loaded }, props ) )
				  )
				: null,
			el( HeadingPanel, props ),
			el(
				components.PanelBody,
				{ title: __( 'Width', 'uamswp-filtered-list' ), initialOpen: false },
				el( components.SelectControl, {
					label: __( 'Content width', 'uamswp-filtered-list' ),
					help: __( 'The background always runs the full width of the page. The heading, list and button stop at this width, the same widths a Group block offers.', 'uamswp-filtered-list' ),
					value: offered( attributes.contentWidth, widths, 'wide' ),
					options: widths,
					onChange: function ( value ) {
						setAttributes( { contentWidth: value } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				attributes.showFilters
					? el( components.SelectControl, {
							label: __( 'Search and filter width', 'uamswp-filtered-list' ),
							help: __( 'The search box and filters stop at this width, centered. They are never wider than the content width above.', 'uamswp-filtered-list' ),
							value: offered( attributes.filtersWidth, widths, 'content' ),
							options: widths,
							onChange: function ( value ) {
								setAttributes( { filtersWidth: value } );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
					  } )
					: null
			),
			el(
				components.PanelBody,
				{ title: __( 'Background', 'uamswp-filtered-list' ), initialOpen: false },
				el( components.SelectControl, {
					label: __( 'Background color', 'uamswp-filtered-list' ),
					help: __( 'Auto alternates white and gray with the UAMS blocks next to it. The colors come from the UAMS 2020 theme.', 'uamswp-filtered-list' ),
					value: offered( attributes.backgroundColor, backgrounds, 'bg-auto' ),
					options: backgrounds,
					onChange: function ( value ) {
						setAttributes( { backgroundColor: value } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el(
					'p',
					null,
					el(
						components.ExternalLink,
						{ href: 'https://communications.uams.edu/web/kb/backgrounds-of-uams-blocks/' },
						__( 'Backgrounds of UAMS blocks', 'uamswp-filtered-list' )
					)
				)
			),
			el( MorePanel, props )
		);

		useSaveLock( props.clientId, canFillIn ? missingSettings( attributes, loaded ) : [] );

		if ( ! settings.tablepressActive ) {
			return el(
				'div',
				blockProps,
				el(
					components.Placeholder,
					{ icon: 'filter', label: __( 'Filtered List', 'uamswp-filtered-list' ) },
					el( 'p', null, __( 'This block reads its list from TablePress. Activate the TablePress plugin to use it.', 'uamswp-filtered-list' ) )
				)
			);
		}

		if ( ! attributes.tableId ) {
			return el(
				'div',
				blockProps,
				inspector,
				el(
					components.Placeholder,
					{
						icon: 'filter',
						label: __( 'Filtered List', 'uamswp-filtered-list' ),
						instructions: tables.length
							? __( 'Choose the TablePress table that holds the list, and a display style.', 'uamswp-filtered-list' )
							: __( 'No TablePress tables yet. Import a spreadsheet into TablePress first.', 'uamswp-filtered-list' ),
					},
					tables.length
						? el( 'div', { className: 'uamswp-fl-editor-setup' }, el( TableAndStyle, props ) )
						: el(
								components.ExternalLink,
								{ href: settings.importUrl },
								__( 'Import a table in TablePress', 'uamswp-filtered-list' )
						  )
				)
			);
		}

		return el(
			'div',
			blockProps,
			inspector,
			el(
				components.Disabled,
				null,
				el( ServerSideRender, {
					block: 'uamswp/filtered-list',
					attributes: attributes,
				} )
			)
		);
	}

	registerBlockType( 'uamswp/filtered-list', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
