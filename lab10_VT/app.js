const categoryNames = {
      scholarship: "Стипендия",
      food: "Еда",
      transport: "Транспорт",
      study: "Учёба",
      cafe: "Кафе",
      freelance: "Фриланс",
      dorm: "Общежитие",
      shopping: "Покупки",
      health: "Здоровье",
      gift: "Подарки"
    };

    const currency = new Intl.NumberFormat("ru-RU", {
      style: "currency",
      currency: "RUB",
      maximumFractionDigits: 0
    });
    const dateFormatter = new Intl.DateTimeFormat("ru-RU");
    const filters = {
      type: document.querySelector("#type-filter"),
      category: document.querySelector("#category-filter"),
      from: document.querySelector("#date-from"),
      to: document.querySelector("#date-to")
    };
    const body = document.querySelector("#transactions");
    const summary = document.querySelector("#summary");
    const status = document.querySelector("#status");
    let transactions = [];
    let sortField = "date";
    let sortDirection = "desc";

    function formatDate(value) {
      return dateFormatter.format(new Date(`${value}T00:00:00`));
    }

    function categoryLabel(value) {
      return categoryNames[value] ?? value;
    }

    function filteredTransactions() {
      return transactions
        .filter((item) => !filters.type.value || item.type === filters.type.value)
        .filter((item) => !filters.category.value || item.category === filters.category.value)
        .filter((item) => !filters.from.value || item.date >= filters.from.value)
        .filter((item) => !filters.to.value || item.date <= filters.to.value)
        .sort((a, b) => {
          const left = sortField === "category"
            ? categoryLabel(a[sortField])
            : a[sortField];
          const right = sortField === "category"
            ? categoryLabel(b[sortField])
            : b[sortField];
          const comparison = typeof left === "number"
            ? left - right
            : String(left).localeCompare(String(right), "ru");
          return comparison * (sortDirection === "asc" ? 1 : -1);
        });
    }

    function appendCell(row, value, className = "") {
      const cell = document.createElement("td");
      cell.textContent = value;
      if (className) cell.className = className;
      row.append(cell);
    }

    function render() {
      const visible = filteredTransactions();
      body.replaceChildren();

      if (visible.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 5;
        cell.className = "empty";
        cell.textContent = "Операций по выбранным фильтрам нет";
        row.append(cell);
        body.append(row);
      } else {
        for (const item of visible) {
          const row = document.createElement("tr");
          appendCell(row, formatDate(item.date));
          appendCell(row, item.type === "income" ? "Доход" : "Расход");
          appendCell(row, categoryLabel(item.category));
          appendCell(row, item.description);
          const signedAmount = item.type === "income" ? item.amount : -item.amount;
          appendCell(
            row,
            `${signedAmount > 0 ? "+" : "−"}${currency.format(Math.abs(signedAmount))}`,
            `amount ${item.type}`
          );
          body.append(row);
        }
      }

      const income = visible
        .filter((item) => item.type === "income")
        .reduce((total, item) => total + item.amount, 0);
      const expenses = visible
        .filter((item) => item.type === "expense")
        .reduce((total, item) => total + item.amount, 0);
      summary.replaceChildren();
      for (const [label, value, className = ""] of [
        ["Доходы", currency.format(income), "income"],
        ["Расходы", currency.format(expenses), "expense"],
        ["Баланс", currency.format(income - expenses)],
        ["Операций", String(visible.length)]
      ]) {
        const item = document.createElement("span");
        const strong = document.createElement("strong");
        strong.textContent = `${label}: `;
        item.append(strong);
        const result = document.createElement("span");
        result.textContent = value;
        if (className) result.className = className;
        item.append(result);
        summary.append(item);
      }

      status.textContent = `Показано операций: ${visible.length} из ${transactions.length}`;
    }

    function populateCategories() {
      const categories = [...new Set(transactions.map((item) => item.category))]
        .sort((a, b) => categoryLabel(a).localeCompare(categoryLabel(b), "ru"));
      for (const category of categories) {
        const option = document.createElement("option");
        option.value = category;
        option.textContent = categoryLabel(category);
        filters.category.append(option);
      }
    }

    document.querySelectorAll("th[data-column]").forEach((header) => {
      header.querySelector("button").addEventListener("click", () => {
        const field = header.dataset.column;
        sortDirection = sortField === field && sortDirection === "asc" ? "desc" : "asc";
        sortField = field;
        document.querySelectorAll("th[data-column]").forEach((item) => {
          const active = item.dataset.column === sortField;
          item.setAttribute("aria-sort", active
            ? (sortDirection === "asc" ? "ascending" : "descending")
            : "none");
          item.querySelector("span").textContent = active
            ? (sortDirection === "asc" ? "▲" : "▼")
            : "";
        });
        render();
      });
    });

    Object.values(filters).forEach((control) => {
      control.addEventListener("change", render);
    });

    document.querySelector("#reset-filters").addEventListener("click", () => {
      Object.values(filters).forEach((control) => { control.value = ""; });
      render();
    });

    async function loadTransactions() {
      try {
        const response = await fetch("./Вариант%201.json");
        if (!response.ok) {
          throw new Error(`Не удалось загрузить JSON (HTTP ${response.status})`);
        }
        const data = await response.json();
        if (!Array.isArray(data) || data.some((item) =>
          !item || typeof item.date !== "string" ||
          !["income", "expense"].includes(item.type) ||
          typeof item.category !== "string" ||
          typeof item.description !== "string" ||
          typeof item.amount !== "number"
        )) {
          throw new Error("JSON имеет неожиданный формат операций");
        }
        transactions = data;
        populateCategories();
        render();
      } catch (error) {
        status.textContent = `Ошибка загрузки данных: ${error.message}. Запустите сервер из папки проекта.`;
        status.classList.add("error");
        body.replaceChildren();
        summary.replaceChildren();
      }
    }

    loadTransactions();
