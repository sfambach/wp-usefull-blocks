/**
 * Editor UI for the UB eBay Offers block.
 */

import { __ } from '@wordpress/i18n';
import { RichText, useBlockProps } from '@wordpress/block-editor';
import { Button, Notice, TextControl } from '@wordpress/components';

import { itemId } from './items';
import './editor.scss';

/**
 * @param {Object}   props
 * @param {Object}   props.attributes
 * @param {Function} props.setAttributes
 * @return {Element} Editor element.
 */
export default function Edit( { attributes, setAttributes } ) {
	const { heading = '', text = '', items = [] } = attributes;
	const blockProps = useBlockProps( { className: 'ub-ebay-offers' } );

	const update = ( index, key, value ) => {
		const next = items.map( ( item, i ) =>
			i === index ? { ...item, [ key ]: value } : item
		);
		setAttributes( { items: next } );
	};

	return (
		<div { ...blockProps }>
			<RichText
				tagName="p"
				className="ub-ebay-offers__heading"
				value={ heading }
				onChange={ ( value ) => setAttributes( { heading: value } ) }
				placeholder={ __( 'Heading…', 'wp-usefull-blocks' ) }
				allowedFormats={ [] }
			/>
			<RichText
				tagName="p"
				className="ub-ebay-offers__text"
				value={ text }
				onChange={ ( value ) => setAttributes( { text: value } ) }
				placeholder={ __( 'Short text…', 'wp-usefull-blocks' ) }
			/>
			<ul className="ub-ebay-offers__list">
				{ items.map( ( item, index ) => (
					<li key={ index } className="ub-ebay-offers__edit-row">
						<TextControl
							__nextHasNoMarginBottom
							label={ __( 'Link text', 'wp-usefull-blocks' ) }
							value={ item.label || '' }
							onChange={ ( value ) =>
								update( index, 'label', value )
							}
						/>
						<TextControl
							__nextHasNoMarginBottom
							label={ __(
								'eBay listing URL',
								'wp-usefull-blocks'
							) }
							value={ item.url || '' }
							onChange={ ( value ) =>
								update( index, 'url', value.trim() )
							}
						/>
						{ item.url && '' === itemId( item.url ) && (
							<Notice status="warning" isDismissible={ false }>
								{ __(
									'No eBay item number found in this URL.',
									'wp-usefull-blocks'
								) }
							</Notice>
						) }
						<Button
							isDestructive
							variant="link"
							onClick={ () =>
								setAttributes( {
									items: items.filter(
										( _, i ) => i !== index
									),
								} )
							}
						>
							{ __( 'Remove', 'wp-usefull-blocks' ) }
						</Button>
					</li>
				) ) }
			</ul>
			<Button
				variant="secondary"
				onClick={ () =>
					setAttributes( {
						items: [ ...items, { label: '', url: '' } ],
					} )
				}
			>
				{ __( 'Add listing', 'wp-usefull-blocks' ) }
			</Button>
			<p className="ub-ebay-offers__hint">
				{ __(
					'Listings that ended or sold out are hidden on the page; the whole box when none is left.',
					'wp-usefull-blocks'
				) }
			</p>
		</div>
	);
}
