### Overview
- Provides daily Taiwan mutual fund value updates.
- Initial release: January 2024.
- 2026 revised version with an improved user interface.

### DCA
- Supports TW/US ETF and mutual funds for dollar-cost averaging.
- `dca/index.html` provides a web form for product selection, monthly amount, recurring date, date range, and buy-back date.
- `dca.php` and `dca2.php` provide DCA backtesting, including multiple recurring dates.
- `MA10alert.php`, `MA20alert.php`, `MA1020alert.php`, and `renderMA1020_chart.php` provide buy-in signals and charts.

### Holdings
- `get-holdings/` retrieves fund holding data for selected funds.

### Data Flow
- `fetchFundValue.php` updates the static fund value page.
- `fundprice2file.php`, `etfprice2file.php`, and `USetfprice2file.php` refresh local price data.
- `fundPerfRatio.php` and `fundPerfRatioFetch.php` compare fund performance.
- `doCountProfit.sh` and `run10yrCountProfit.sh` generate profit reports.
