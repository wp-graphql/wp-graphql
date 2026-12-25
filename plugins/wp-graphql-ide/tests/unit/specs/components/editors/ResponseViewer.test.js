import '@testing-library/jest-dom';
import React from 'react';
import { fireEvent, render, screen } from '@testing-library/react';
import { activateHover, EditorView } from '@codemirror/view';
import { ResponseViewer } from '../../../../../src/components/editors/ResponseViewer';

// #4837: exercise the JSON parser and hover handler together, without relying
// on pointer geometry that jsdom doesn't implement.
function hover(value, target) {
	const { container } = render(<ResponseViewer value={value} />);
	const view = EditorView.findFromDOM(container.querySelector('.cm-editor'));
	activateHover(view, value.indexOf(target) + 1, 1);
}

describe('Response image previews', () => {
	it('previews only the hovered URL and reports its intrinsic size', () => {
		const url = 'https://images.example.org/photo.JPG?width=300';
		hover(JSON.stringify({ first: '/other.png', photo: url }), 'photo.JPG');
		const image = screen.getByRole('presentation');
		expect(image).toHaveAttribute('src', url);
		expect(image).toHaveAttribute('referrerpolicy', 'no-referrer');
		Object.defineProperties(image, {
			naturalWidth: { value: 300 },
			naturalHeight: { value: 150 },
		});
		fireEvent.load(image);
		expect(screen.getByText('300 × 150')).toBeVisible();
	});

	it('replaces a failed image with a readable message', () => {
		hover('["/uploads/missing.png"]', 'missing');
		fireEvent.error(screen.getByRole('presentation'));
		expect(screen.getByText('Image unavailable')).toBeVisible();
	});

	it.each([
		['{"/file.png":"text"}', 'file'],
		['["javascript:bad.png"]', 'bad'],
		['["https://example.org/?path=file.png"]', 'file'],
		['["not an image.png"]', 'image'],
	])('ignores non-image tokens in %s', (json, token) => {
		hover(json, token);
		expect(document.querySelector('img')).toBeNull();
	});
});
