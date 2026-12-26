// Made by @eugene-erg/sync from the schema of the server: change that, and not this.

/** What the server has. */
export interface Server {
  types: {
    /** Something to do. */
    task: {
      key: { readonly id: number };
      version: { readonly revision: number };
      fields: {
        /** whether it is done already */
        readonly isDone: boolean;
        /** the address of a picture of it */
        readonly photo: string | null;
        /** what is to be done */
        readonly title: string;
      };
    };
  };
  reads: {
    /** The tasks of the user, the old ones first. */
    tasks: {
      returns: 'task';
      list: true;
    };
  };
  commands: {
    /**
     * Adds a task to the end of the list.
     * May be refused:
     * - `not_a_photo`: It is no picture, or one of more than 50 megapixels.
     */
    addTask: {
      args: {
        readonly id: string;
        /** what is to be done */
        readonly title: string;
        /**
         * a picture of it
         * A file: what `sync.file()` gives.
         */
        readonly photo?: string | null;
      };
    };
    /** Marks a task as done. */
    finishTask: { args: { readonly id: number | string } };
  };
}
