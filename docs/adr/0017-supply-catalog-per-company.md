# Supply catalog belongs to a Company

Each Company has its own supply items. Stock stays on a Project inside that Company. Need location stays free text. This drops the global-catalog rule in [0003](0003-supplies-stock-scoped-by-project.md). The rest of that decision stands: no warehouse, and stock is per Project.

## Considered options

- One shared catalog, with only the quantity split by Project: rejected. That catalog was shared because the system had one company. Adikara items would show up on ARKA stock screens.
