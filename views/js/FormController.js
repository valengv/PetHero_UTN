// -> CONST ADDRESS
const street = document.getElementById("street");
const nro = document.getElementById("nro");
// <- CONST ADDRESS

// -> PREFERENCIAS DE CUIDADO
const guardianPrefs = document.getElementById("guardian_prefs");
// <- PREFERENCIAS DE CUIDADO

// -> CONST COST
const cost = document.getElementById("cost");
// <- CONST COST

function enabledFields()
{    
    street.disabled = false;
    nro.disabled = false;
    guardianPrefs.disabled = false;
    cost.disabled = false;
}

function disabledFields()
{
    street.disabled = true;
    nro.disabled = true;
    guardianPrefs.disabled = true;
    cost.disabled = true;
}
