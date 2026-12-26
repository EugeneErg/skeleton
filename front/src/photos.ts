import type { Client } from '@eugene-erg/sync';
import type { Entrance } from './entrance';
import type { Server } from './server';

/** The photos as addresses for <img>: it cannot send the token by itself, and one that is not sent yet is only here. */
export class Photos {
  private readonly known = new Map<string, Promise<string | null>>();

  constructor(private readonly sync: Client<Server>, private readonly entered: Entrance) {}

  /** @param photo what a task has: the name of a file of this device, or an address of the server */
  address(photo: string): Promise<string | null> {
    const known = this.known.get(photo) ?? this.load(photo).then((blob) => {
      if (blob === null) {
        this.known.delete(photo);          // the next time it may be there
      }

      return blob === null ? null : URL.createObjectURL(blob);
    });
    this.known.set(photo, known);

    return known;
  }

  private async load(photo: string): Promise<Blob | null> {
    if (!photo.startsWith('/')) {
      return this.sync.blob(photo);
    }

    const response = await fetch(photo, { headers: { Authorization: `Bearer ${this.entered.token}` } }).catch(() => null);

    return response?.ok === true ? response.blob() : null;
  }
}
