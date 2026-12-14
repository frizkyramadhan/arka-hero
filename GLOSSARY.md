# Employment

People, sites, and documents that belong to a legal entity inside ARKA HERO.

## Language

**Company**:
A legal entity that owns its employees, **Project**s, and documents. More than two **Company**s can exist.
_Avoid_: Project, a yes/no subsidiary flag

**ARKA**:
The **Company** PT. Arkananta Apta Pratista.
_Avoid_: ARKA HERO, Project

**Adikara**:
The **Company** Adikara Mulia.
_Avoid_: an ARKA Project

**Project**:
A site or contract that belongs to exactly one **Company**. Its code identifies that site across the whole system. A **Project** does not move to another **Company**.
_Avoid_: Company, legal entity

**NIK**:
The employee number of a person employed by one **Company**. Unique inside that **Company**. The same digits in another **Company** are a different employee. A **NIK** names an **Employee** only together with that **Company**.
_Avoid_: identity card, a number unique across every Company

**Employee**:
A person employed by one **Company**, identified there by a **NIK**. The same human employed by two **Company**s is two **Employee**s.
_Avoid_: User, identity card

**Mutasi**:
A **Project** transfer inside one **Company** that does not end employment.
_Avoid_: a move to another Company

**Department**:
An organizational unit every **Company** uses. One list for the whole system.
_Avoid_: a department owned by one Company

**Letter Category**:
A kind of document. Every **Company** uses the same list of kinds.
_Avoid_: Letter Number

**Letter Number**:
The number issued for a document. Counted per **Project** inside one **Company**. Every **Company** uses the same sequence form, such as PAR0001. The **Company code** is only the label in numbers that already name the company, such as a LOT (`ARKA/PAR0001/...`) or an LG (`PAR0001/ARKA/LG/...`).
_Avoid_: Letter Category, Project code

**Company code**:
The label that stands where **ARKA** stands in a LOT or LG number. Chosen when the **Company** is created. The letter sequence itself does not gain this code as an ending.
_Avoid_: Project code

**Letter Subject**:
A subject option under a **Letter Category**. Every **Company** uses the same list.
_Avoid_: Letter Number

**Document template**:
The letterhead and body one **Company** owns for a **Letter Category**. Changing one **Company**'s template does not change another's. A **Company** may start from a copy of another's wording.
_Avoid_: one shared template for every Company

**Identity card**:
The civil identity number of an **Employee**. Unique inside one **Company**. The same number may belong to an **Employee** of another **Company**.
_Avoid_: NIK

**User**:
An account that may be allowed into more than one **Company** and works in one **Active Company** at a time. Login returns to the last **Active Company**. The account links to at most one **Employee**. It acts as that **Employee** only when the **Active Company** is that **Employee**'s **Company**.
_Avoid_: Employee, one Employee per Company on the same account

**Active Company**:
The single **Company** a **User** is working in. Lists, pickers, and issued numbers stay inside it. Opening a document of another **Company** switches here when the **User** may enter that **Company** and their **Role** may view the document. Otherwise the document is refused.
_Avoid_: a combined view of every Company

**Role**:
A named set of permissions. Every **Company** shares the catalog of roles. Holding a **Role** sits on the **User** and applies in every **Company** that **User** may enter.
_Avoid_: a separate grant per Company

**Approval route**:
The sequence of approvers for documents of one **Company**. An approver is a **User** allowed into that **Company**, and need not be an **Employee** there.
_Avoid_: a route shared by every Company

**Department assignment**:
A **User**'s membership in a shared **Department**. It follows that **User** into every **Company** they may enter.
_Avoid_: a separate membership per Company

**Project assignment**:
The **Project**s of one **Company** that a **User** works with. Access to the **Company** does not assign every **Project**. An administrator sees every **Project** of the **Active Company**.
_Avoid_: Company access

**Reference catalog**:
A list every **Company** uses: religions, banks, national holidays, leave types, positions, grades, levels, **Department**s, transportations, accommodations, business partners, **Letter Category**s, **Letter Subject**s, and the catalog of **Role**s and permissions.
_Avoid_: Project, Supply Item

**Company master**:
A list that belongs to one **Company**: **Project**s, meeting rooms, supply item categories, disciplinary criteria, the activity log, and the fuel-bot whitelist.
_Avoid_: Reference catalog

**Supply Item**:
A catalog item that belongs to one **Company**. Its stock belongs to a **Project** of that **Company**.
_Avoid_: a catalog shared by every Company
