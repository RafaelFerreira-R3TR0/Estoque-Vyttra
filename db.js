let db = {
    produtos: JSON.parse(localStorage.getItem("produtos")) || [],
    historico: JSON.parse(localStorage.getItem("historico")) || []
};

function salvarDB() {
    localStorage.setItem("produtos", JSON.stringify(db.produtos));
    localStorage.setItem("historico", JSON.stringify(db.historico));
}