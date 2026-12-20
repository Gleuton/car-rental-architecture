export function imageFile(name) {
    return new File(['image-bytes'], name, { type: 'image/png' });
}

export function fileSelection(...files) {
    return { target: { files, value: files.length ? `C:\\fakepath\\${files[0].name}` : '' } };
}
