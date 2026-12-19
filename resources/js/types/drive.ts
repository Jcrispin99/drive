export type DriveItemType = 'folder' | 'file';

/** Points at one folder or file, the shape the .zip download endpoint understands. */
export type DriveItemRef = {
    type: DriveItemType;
    id: number;
};

/** A folder or file as the browser lists it: enough to select it and to put it in the basket. */
export type DriveItem = DriveItemRef & {
    name: string;
    /** Bytes for a file; folders do not report a size. */
    size: number | null;
    /** Where it was picked from, e.g. the folder name, so the basket can say "de Facturas". */
    from: string | null;
};
