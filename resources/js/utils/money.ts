export const money = (cost: App.Data.Costs.CostData | null): string => {
    if (cost === null) {
        return 'Not recorded';
    }

    if (cost.pounds === null) {
        return cost.sessions === 0 ? '—' : 'Unknown';
    }

    const amount = cost.pounds > 0 && cost.pounds < 0.01 ? '<£0.01' : `£${cost.pounds.toFixed(2)}`;

    return cost.unknown > 0 ? `${amount} + ${cost.unknown} unknown` : amount;
};
