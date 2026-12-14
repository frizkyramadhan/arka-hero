# Opening a document switches to its Company when access already exists

A user may open a document of a company other than the active one only when two grants they already have both hold: they may enter that company, and their role may view that document. The active company then becomes the document's company. There is no extra permission for the switch. If either grant is missing, the document is refused.

## Considered options

- A new permission just for following a link across companies: rejected. Company access plus the document permission is the grant.
- Leave the active company unchanged and open the other company's document inside it: rejected. One screen works in one company.
