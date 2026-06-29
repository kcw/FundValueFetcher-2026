#!/bin/bash

start_year=2020
end_year=2025

# Monthly invest in year (N) and (N+1), redeem in (N+2) July 1st

for year in $(seq $start_year $end_year); do
    start_date="${year}0101"
    end_date="$(($year + 0))1230"
    output_file="B${year}-S$(($year + 1)).txt"

    # Execute the command (start, end, redeem)
    echo "./doCountProfit.sh 5 10000 $start_date $end_date $(($year + 1))0601 > $output_file"
    ./doCountProfit.sh       5 10000 $start_date $end_date $(($year + 1))0601 > $output_file
done
