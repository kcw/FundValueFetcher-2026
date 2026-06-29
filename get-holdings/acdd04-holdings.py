import requests
from bs4 import BeautifulSoup

def get_fund_portfolio_data():
    """
    發送請求至安聯投信網站，抓取基金持股分析資料。
    """
    # --- 設定請求參數 ---
    url = 'https://tw.allianzgi.com/zh-tw/products-solutions/taiwan-onshore/allianz-global-investors-taiwan-technology-fund/portfolioanalysis'

    # 從您的 curl 請求中提取必要的 Headers
    # ⚠️ 建議使用最新的 Headers 和 Cookies，避免因過期而被阻擋
    headers = {
        'accept': '*/*',
        'accept-language': 'zh-TW,zh;q=0.9,en-US;q=0.8,en;q=0.7',
        'cache-control': 'no-cache',
        'pragma': 'no-cache',
        'referer': 'https://tw.allianzgi.com/zh-tw/products-solutions/taiwan-onshore/allianz-global-investors-taiwan-technology-fund?nav=portfolioanalysis',
        'user-agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36',
        'sec-fetch-dest': 'empty',
        'sec-fetch-mode': 'cors',
        'sec-fetch-site': 'same-origin',
        'x-requested-with': 'XMLHttpRequest'
    }

    # 提取 Cookies 字串
    # 請注意，這些 Cookies 可能已經過期，如果執行失敗，請更新 Cookies。
    cookies_str = 'taiwan#lang=zh-TW; shell#lang=en; ASP.NET_SessionId=q2mm14q2mqjocftlz4ja0uac; FormsAuthKey=1; AllianzGIRoleCookie=d100975e-188a-4957-8c53-7113125192c7; OptanonAlertBoxClosed=2025-11-24T01:43:50.830Z; SC_ANALYTICS_GLOBAL_COOKIE=41a8cccb051b4e8fb4caeb06121612f4|False; BIGipServer~WEB~Allianzgi_Prod_Pool_CD=\u00214sm9/7sakjlQkI74WPkCCcYowC9YYzFZbxRdERt0afxjcb1LpHnXFouoN4GFWu9zTgFZ2pY3R3ukC3E=; BIGipServerEU_EXT_WEB_prod_allianzgi_com_443_pool=\u0021Jgbqe5/b8Wrc711Ved/3B2Rb+MP3qwp0sOte6a19+J+QrJmUr7nSYnLlIz7Myzb3OzPs70fDyJQvQHI=; TS01109f94=01078afba576cdaeef2ff01235db6206d0a33efd524489916c11a6293017152ce92ea98ca8b7278a1a8a9cf5a35e68a98ef60616526e057fd527867214972232669d6f8a1fd0366f89b5afdc773cb59552bbbcd08bbc8aa4e4188b593517f7af0c00887b6e36ed8f44b5a1cfd4e8db5b4bf981a95d65be0ea9dfcf560b002ea97fa73c5f3c45b24e29e74d8fada8c988d0f2e6eab94027f2ad3b0fbd1a147b971c9e71f3b38a94e4a5d4ad792ac08c916e3e2f7cad864191cf3d1616465e51ff2a7013d1d4; OptanonConsent=isIABGlobal=false&datestamp=Mon+Nov+24+2025+09%3A54%3A20+GMT%2B0800+(%E5%8F%B0%E5%8C%97%E6%A8%99%E6%BA%96%E6%99%82%E9%96%93)&version=6.31.0&hosts=&landingPath=NotLandingPage&groups=1%3A1%2C2%3A1%2C4%3A1%2C3%3A1&geolocation=%3B&AwaitingReconsent=false'
    
    # 💥 修正後的 Cookie 處理邏輯：使用 maxsplit=1 避免 ValueError
    try:
        cookies = dict(item.split('=', 1) for item in cookies_str.split('; ') if '=' in item)
    except ValueError as e:
        print(f"❌ 處理 Cookies 時發生錯誤：{e}")
        return

    # --- 執行請求並解析資料 ---
    try:
        #print(f"正在從URL抓取資料...")
        # 發送 GET 請求
        response = requests.get(url, headers=headers, cookies=cookies, timeout=15)
        response.raise_for_status()  # 檢查請求是否成功 (200 OK)
        
        # 使用 BeautifulSoup 解析 HTML 內容
        soup = BeautifulSoup(response.text, 'html.parser')
        
        # 尋找您需要的表格容器 (根據 data-table-filter-container="AP_BD_MIT")
        table_container = soup.find('div', {'data-table-filter-container': 'AP_BD_MIT'})
        
        if not table_container:
            print("⚠️ 找不到目標表格容器 (AP_BD_MIT)，可能網站結構已改變或請求被阻擋。")
            return

        table = table_container.find('table')
        if not table:
            print("⚠️ 找到容器但找不到目標表格 (<table>)。")
            return

        # 提取資料日期
        data_date_element = table_container.find('div', {'data-switch-content': True})
        data_date = data_date_element['data-switch-content'] if data_date_element else '資料日期 N/A'
        
        # 提取表頭 (Headers)
        headers_list = []
        header_cells = table.find('thead').find_all('th')
        for cell in header_cells:
            header_text = cell.find('span', class_='c-table__text').get_text(strip=True)
            headers_list.append(header_text)

        # 提取表格內容 (Rows)
        data_rows = []
        # 尋找所有具有 js-fund-table-items class 的資料列
        rows = table.find('tbody').find_all('tr', class_='js-fund-table-items')
        
        for row in rows:
            row_data = {}
            # 尋找所有 <th> 和 <td> 標籤
            cells = row.find_all(['th', 'td'], class_='c-table--key-value')
            
            # 確保欄位數量與表頭數量一致
            if len(cells) == len(headers_list):
                for i, cell in enumerate(cells):
                    # 提取 span 標籤內的文字，並去除空白
                    # 使用 .get_text(strip=True) 可以處理您範例中的多餘換行和空白
                    cell_text = cell.find('span', class_='c-table__text').get_text(strip=True)
                    row_data[headers_list[i]] = cell_text
                data_rows.append(row_data)

        # 輸出結果
        print(f"--- {data_date} ---")
        
        if data_rows:
            # 格式化輸出到控制台
            # 計算每欄最大寬度，讓輸出更整齊
            column_widths = {header: len(header) for header in headers_list}
            for row in data_rows:
                for header in headers_list:
                    column_widths[header] = max(column_widths[header], len(row[header]))

            # 打印表頭
            header_line = " | ".join(header.ljust(column_widths[header]) for header in headers_list)
            print("=" * (len(header_line)))
            print(header_line)
            print("=" * (len(header_line)))
            
            # 打印每一行數據
            for row in data_rows:
                row_output = " | ".join(row[header].ljust(column_widths[header]) for header in headers_list)
                print(row_output)
        else:
            print("NO DATA")

    except requests.exceptions.HTTPError as errh:
        print(f"❌ HTTP 錯誤發生: {errh}")
        print("請檢查您的 Cookies 或 Headers 是否需要更新。")
    except requests.exceptions.RequestException as err:
        print(f"❌ 發生連線/請求錯誤: {err}")

# 執行主要函數
if __name__ == "__main__":
    print("安聯台灣科技")
    get_fund_portfolio_data()
