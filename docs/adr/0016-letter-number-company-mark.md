# Letter numbers stay per project, with a company mark outside ARKA

A letter number is still counted per project inside one Company. Every company, including Adikara, uses the same sequence form as ARKA (`PAR0001`, with no company ending). The company code is only the label in numbers that already name the company: a LOT starts with that code (`ADIKARA/PAR0001/HR-...`) and an LG places it in the same slot as ARKA (`PAR0001/ADIKARA/LG/...`). Each company keeps its own counter. Project codes stay unique across the whole system. Supply document numbers keep the project code and gain no company ending. Letter categories and letter subjects stay one shared list.

## Considered options

- One counter shared by every company: rejected. The series would mix even when each row named its owner.
- One company-wide sequence that restarts ARKA: rejected. ARKA numbers are already per project, and folding those projects into one counter would collide.
