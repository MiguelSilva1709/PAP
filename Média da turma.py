# Gestor de Notas - Programa gerado com apoio de IA
# Requisitos: entrada de dados, estruturas de decisão, repetição e listas.
# Funcionalidades:
#  - Permite registar vários alunos e várias notas por aluno
#  - Calcula média por aluno e média da turma
#  - Classifica desempenho (Excelente/Bom/Suficiente/Insuficiente)
#  - Mostra resumo e melhor aluno

def ler_float_entre(mensagem, minimo=0.0, maximo=20.0):
    """Lê um número float do utilizador entre minimo e maximo (aceita vírgula)."""
    while True:
        texto = input(mensagem).strip()
        try:
            v = float(texto.replace(",", "."))
        except ValueError:
            print("Por favor insere um número válido (ex: 14.5).")
            continue
        if v < minimo or v > maximo:
            print(f"Valor fora do intervalo [{minimo} - {maximo}]. Tenta outra vez.")
            continue
        return v

def classificar_media(media):
    """Classifica uma média em categorias."""
    if media >= 16:
        return "Excelente"
    elif media >= 14:
        return "Bom"
    elif media >= 10:
        return "Suficiente"
    else:
        return "Insuficiente"

def registar_aluno_manual():
    """Regista um aluno com várias notas. Retorna dict {'nome', 'notas'} ou None."""
    nome = input("Nome do aluno (ou ENTER para terminar): ").strip()
    if nome == "":
        return None
    notas = []
    print("Introduz notas (termina com ENTER em vez de número).")
    while True:
        texto = input("  Nota (0-20, ENTER para terminar): ").strip()
        if texto == "":
            break
        try:
            n = float(texto.replace(",", "."))
        except ValueError:
            print("  Entrada inválida. Tenta de novo.")
            continue
        if not (0 <= n <= 20):
            print("  Nota fora do intervalo 0-20.")
            continue
        notas.append(n)
    if len(notas) == 0:
        print("  Sem notas; o aluno não foi registado.")
        return None
    return {"nome": nome, "notas": notas}

def resumo_turma(alunos):
    """Mostra um resumo com média por aluno, classificação, média da turma e melhor aluno."""
    if not alunos:
        print("Nenhum aluno registado.")
        return
    print("\n--- Resumo da Turma ---")
    soma_medias = 0
    melhor = None
    for a in alunos:
        media = sum(a["notas"]) / len(a["notas"])
        soma_medias += media
        classificacao = classificar_media(media)
        print(f'{a["nome"]}: média = {media:.2f}, classificação = {classificacao} (notas: {a["notas"]})')
        if melhor is None or media > melhor[1]:
            melhor = (a["nome"], media)
    media_turma = soma_medias / len(alunos)
    print(f"\nMédia da turma: {media_turma:.2f}")
    print(f"Melhor aluno: {melhor[0]} com média {melhor[1]:.2f}")

def main():
    print("Gestor de Notas - Programa interativo")
    alunos = []
    while True:
        resultado = registar_aluno_manual()
        if resultado is None:
            # Se utilizador pressionou ENTER sem nome, pergunta se quer terminar
            resposta = input("Deseja terminar a introdução de alunos? (s/n): ").strip().lower()
            if resposta in ('s', 'sim'):
                break
            else:
                continue
        alunos.append(resultado)
    resumo_turma(alunos)

if __name__ == '__main__':
    main()

