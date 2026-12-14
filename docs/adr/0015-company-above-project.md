# Company sits above Project

ARKA HERO stays one application and one database. A Company is the legal entity that owns employees, projects, and documents. Project remains a site inside one Company. Adikara Mulia is a Company beside PT. Arkananta Apta Pratista, and further companies can be added in the same shape. NIK is unique per Company. The identity card is unique per Company too, so the same number may appear on two employees of two Companies. The same human employed by two Companies is two employees, and a mutasi does not cross Companies. Departments are one shared list. Approval routes belong to one Company. Every row that already exists belongs to ARKA. Employee, leave, official travel, recruitment, flight, vehicle FOA, room and consumption, supplies, and letter numbers are all partitioned by Company.

## Considered options

- A second database and installation: rejected. The document workflows are the same product, so a second copy would split every later fix.
- Adikara as another Project in the current pool: rejected. Project is a site. Active NIK is unique across the whole database today, and several screens already list employees from every project.
