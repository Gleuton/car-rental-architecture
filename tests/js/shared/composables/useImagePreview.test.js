import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useImagePreview } from '@shared/composables/useImagePreview.js';
import { mountComposable } from '../../support/mountComposable.js';

function imageFile(name) {
    return new File(['image-bytes'], name, { type: 'image/png' });
}

function fileSelection(...files) {
    return { target: { files, value: files.length ? `C:\\fakepath\\${files[0].name}` : '' } };
}

let onFileSelected;

beforeEach(() => {
    onFileSelected = vi.fn();
    URL.createObjectURL = vi.fn((file) => `blob:${file.name}`);
    URL.revokeObjectURL = vi.fn();
});

afterEach(() => {
    delete URL.createObjectURL;
    delete URL.revokeObjectURL;
});

describe('useImagePreview', () => {
    it('hands the selected file to the form and previews it', () => {
        const logo = imageFile('logo.png');
        const { composable } = mountComposable(() => useImagePreview(onFileSelected));

        composable.handleImage(fileSelection(logo));

        expect(onFileSelected).toHaveBeenCalledWith(logo);
        expect(composable.previewImage.value).toBe('blob:logo.png');
    });

    it('ignores a selection without a file', () => {
        const { composable } = mountComposable(() => useImagePreview(onFileSelected));

        composable.handleImage(fileSelection());

        expect(onFileSelected).not.toHaveBeenCalled();
        expect(composable.previewImage.value).toBeNull();
    });

    it('releases the previous preview when another file is selected', () => {
        const { composable } = mountComposable(() => useImagePreview(onFileSelected));
        composable.handleImage(fileSelection(imageFile('first.png')));

        composable.handleImage(fileSelection(imageFile('second.png')));

        expect(URL.revokeObjectURL).toHaveBeenCalledExactlyOnceWith('blob:first.png');
        expect(composable.previewImage.value).toBe('blob:second.png');
    });

    it('removes the preview, releases it and empties the file input on reset', () => {
        const selection = fileSelection(imageFile('logo.png'));
        const { composable } = mountComposable(() => useImagePreview(onFileSelected));
        composable.handleImage(selection);

        composable.resetImage();

        expect(composable.previewImage.value).toBeNull();
        expect(URL.revokeObjectURL).toHaveBeenCalledExactlyOnceWith('blob:logo.png');
        expect(selection.target.value).toBe('');
    });

    it('resets safely before any file was selected', () => {
        const { composable } = mountComposable(() => useImagePreview(onFileSelected));

        composable.resetImage();

        expect(composable.previewImage.value).toBeNull();
        expect(URL.revokeObjectURL).not.toHaveBeenCalled();
    });

    it('releases the preview when the form is closed', () => {
        const { composable, unmount } = mountComposable(() => useImagePreview(onFileSelected));
        composable.handleImage(fileSelection(imageFile('logo.png')));

        unmount();

        expect(URL.revokeObjectURL).toHaveBeenCalledExactlyOnceWith('blob:logo.png');
    });

    it('releases each preview only once', () => {
        const { composable, unmount } = mountComposable(() => useImagePreview(onFileSelected));
        composable.handleImage(fileSelection(imageFile('logo.png')));
        composable.resetImage();

        unmount();

        expect(URL.revokeObjectURL).toHaveBeenCalledOnce();
    });
});
