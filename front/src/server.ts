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
    /** Adds a task to the end of the list. */
    addTask: {
      args: {
        readonly id: string;
        /** what is to be done */
        readonly title: string;
      };
    };
    /** Marks a task as done. */
    finishTask: { args: { readonly id: number | string } };
  };
}
